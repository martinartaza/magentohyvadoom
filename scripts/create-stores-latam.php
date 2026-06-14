#!/usr/bin/env php
<?php
/**
 * Script para crear tiendas multi-país en Magento 2
 * Ejecutar: warden env exec php-fpm php scripts/create-stores-latam.php
 *
 * Requiere estar en el directorio raíz del proyecto Magento
 */

use Magento\Framework\App\Bootstrap;

require __DIR__ . '/../app/bootstrap.php';

$bootstrap = Bootstrap::create(BP, $_SERVER);
$objectManager = $bootstrap->getObjectManager();
$state = $objectManager->get(\Magento\Framework\App\State::class);

try {
    $state->setAreaCode(\Magento\Framework\App\Area::AREA_ADMINHTML);
} catch (\Exception $e) {
    // Ya puede estar seteado
}

$storeManager = $objectManager->get(\Magento\Store\Model\StoreManagerInterface::class);
$websiteRepository = $objectManager->get(\Magento\Store\Api\WebsiteRepositoryInterface::class);
$groupRepository = $objectManager->get(\Magento\Store\Api\GroupRepositoryInterface::class);
$storeRepository = $objectManager->get(\Magento\Store\Api\StoreRepositoryInterface::class);

$storesConfig = [
    ['code' => 'chile',     'name' => 'Chile',     'group' => 'doom_cl', 'currency' => 'CLP', 'mp_site_id' => 'MLC'],
    ['code' => 'argentina', 'name' => 'Argentina', 'group' => 'doom_ar', 'currency' => 'ARS', 'mp_site_id' => 'MLA'],
    ['code' => 'brasil',    'name' => 'Brasil',    'group' => 'doom_br', 'currency' => 'BRL', 'mp_site_id' => 'MLB'],
    ['code' => 'colombia',  'name' => 'Colombia',  'group' => 'doom_co', 'currency' => 'COP', 'mp_site_id' => 'MCO'],
    ['code' => 'peru',      'name' => 'Perú',      'group' => 'doom_pe', 'currency' => 'PEN', 'mp_site_id' => 'MPE'],
    ['code' => 'mexico',    'name' => 'México',    'group' => 'doom_mx', 'currency' => 'MXN', 'mp_site_id' => null],
];

$websiteCode = 'doom_latam';
$websiteName = 'Doom LATAM';

echo "=== Creando tiendas multi-país ===\n\n";

// 1. Crear o obtener Website
try {
    $website = $websiteRepository->get($websiteCode);
    echo "Website '$websiteCode' ya existe (ID: {$website->getId()})\n";
} catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
    $websiteFactory = $objectManager->get(\Magento\Store\Model\WebsiteFactory::class);
    $website = $websiteFactory->create();
    $website->setCode($websiteCode);
    $website->setName($websiteName);
    $website->setDefaultGroupId(0);
    $website->setIsDefault(0);
    $website->save();
    echo "Website '$websiteCode' creado (ID: {$website->getId()})\n";
}

$websiteId = $website->getId();
$rootCategoryId = 2; // Categoría raíz por defecto

// 2. Crear Store Groups y Store Views
foreach ($storesConfig as $config) {
    $storeCode = $config['code'];
    $storeName = $config['name'];
    $groupCode = $config['group'];

    try {
        $existingStore = $storeRepository->get($storeCode);
        echo "Store View '$storeCode' ya existe (ID: {$existingStore->getId()})\n";
        continue;
    } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
        // No existe, crear
    }

    // Crear Store Group
    $groupFactory = $objectManager->get(\Magento\Store\Model\GroupFactory::class);
    $group = $groupFactory->create();
    $group->setWebsiteId($websiteId);
    $group->setName($storeName);
    $group->setRootCategoryId($rootCategoryId);
    $group->setCode($groupCode);
    $group->save();

    // Crear Store View
    $storeFactory = $objectManager->get(\Magento\Store\Model\StoreFactory::class);
    $store = $storeFactory->create();
    $store->setCode($storeCode);
    $store->setWebsiteId($websiteId);
    $store->setGroupId($group->getId());
    $store->setName($storeName);
    $store->setSortOrder(0);
    $store->setIsActive(1);
    $store->save();

    // Actualizar default_store_id del group
    $group->setDefaultStoreId($store->getId());
    $group->save();

    echo "  ✓ $storeName ($storeCode) - Moneda: {$config['currency']}\n";
}

echo "\n=== Tiendas creadas ===\n";
echo "URLs disponibles:\n";
foreach ($storesConfig as $c) {
    echo "  https://app.doom.test/{$c['code']}/\n";
}

// Activar "Add Store Code to URLs" para scope default
$configWriter = $objectManager->get(\Magento\Framework\App\Config\Storage\WriterInterface::class);
$configWriter->save('web/url/use_store', '1', 'default', 0);
echo "\n✓ Configuración 'Add Store Code to URLs' activada.\n";

// Flush cache
$cacheManager = $objectManager->get(\Magento\Framework\App\Cache\Manager::class);
$cacheManager->flush(['config', 'full_page']);
echo "✓ Caché limpiada.\n";

echo "\nSiguiente paso: Configurar moneda y MercadoPago por cada Store View en Stores → Configuration.\n";
