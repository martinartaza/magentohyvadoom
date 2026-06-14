#!/usr/bin/env php
<?php
/**
 * Reestructura multi-store: 1 Website por país (en lugar de Doom LATAM con varios stores).
 * Elimina doom_latam y crea: doom_argentina, doom_chile, doom_brasil, doom_colombia, doom_peru, doom_mexico
 *
 * Cada website tendrá su propio Base Currency (configurar manualmente en Admin).
 *
 * Ejecutar: warden env exec php-fpm php scripts/restructure-websites-per-country.php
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

$websiteRepository = $objectManager->get(\Magento\Store\Api\WebsiteRepositoryInterface::class);
$groupRepository = $objectManager->get(\Magento\Store\Api\GroupRepositoryInterface::class);
$storeRepository = $objectManager->get(\Magento\Store\Api\StoreRepositoryInterface::class);
$groupCollectionFactory = $objectManager->get(\Magento\Store\Model\ResourceModel\Group\CollectionFactory::class);
$storeCollectionFactory = $objectManager->get(\Magento\Store\Model\ResourceModel\Store\CollectionFactory::class);
$registry = $objectManager->get(\Magento\Framework\Registry::class);

$countriesConfig = [
    ['code' => 'argentina', 'name' => 'Argentina', 'website' => 'doom_argentina', 'currency' => 'ARS'],
    ['code' => 'chile',     'name' => 'Chile',     'website' => 'doom_chile',     'currency' => 'CLP'],
    ['code' => 'brasil',    'name' => 'Brasil',    'website' => 'doom_brasil',    'currency' => 'BRL'],
    ['code' => 'colombia',  'name' => 'Colombia',  'website' => 'doom_colombia',  'currency' => 'COP'],
    ['code' => 'peru',      'name' => 'Perú',      'website' => 'doom_peru',      'currency' => 'PEN'],
    ['code' => 'mexico',    'name' => 'México',    'website' => 'doom_mexico',    'currency' => 'MXN'],
];

$rootCategoryId = 2;

echo "=== Reestructurando: 1 Website por país ===\n\n";

// ========== PASO 1: Eliminar doom_latam ==========
// isSecureArea permite eliminar stores/websites (operación restringida por defecto)
$registry->unregister('isSecureArea');
$registry->register('isSecureArea', true);

try {
    $oldWebsiteCode = 'doom_latam';
    try {
        $oldWebsite = $websiteRepository->get($oldWebsiteCode);
        $oldWebsiteId = $oldWebsite->getId();

        echo "Eliminando website '$oldWebsiteCode' y sus stores...\n";

        // Obtener stores del website
        $storeCollection = $storeCollectionFactory->create();
        $storeCollection->addFieldToFilter('website_id', $oldWebsiteId);
        $storesToDelete = [];
        foreach ($storeCollection as $store) {
            if ($store->getId() != 1) { // No borrar default store
                $storesToDelete[] = $store;
            }
        }

        // Eliminar stores primero
        foreach ($storesToDelete as $store) {
            try {
                $store->delete();
                echo "  ✓ Store eliminado: {$store->getCode()}\n";
            } catch (\Exception $e) {
                echo "  ⚠ Error eliminando store {$store->getCode()}: {$e->getMessage()}\n";
            }
        }

        // Eliminar store groups (limpiar default_store_id antes por FK)
        $groupCollection = $groupCollectionFactory->create();
        $groupCollection->addFieldToFilter('website_id', $oldWebsiteId);
        foreach ($groupCollection as $group) {
            try {
                $group->setDefaultStoreId(0);
                $group->save();
                $group->getResource()->delete($group);
                echo "  ✓ Store group eliminado: {$group->getName()}\n";
            } catch (\Exception $e) {
                echo "  ⚠ Error eliminando group {$group->getName()}: {$e->getMessage()}\n";
            }
        }

        // Eliminar website
        $oldWebsite->getResource()->delete($oldWebsite);
        echo "  ✓ Website '$oldWebsiteCode' eliminado\n";

    } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
        echo "Website '$oldWebsiteCode' no existe, continuando...\n";
    }
} finally {
    $registry->unregister('isSecureArea');
    $registry->register('isSecureArea', false);
}

echo "\n";

// ========== PASO 2: Crear 1 Website por país ==========
$websiteFactory = $objectManager->get(\Magento\Store\Model\WebsiteFactory::class);
$groupFactory = $objectManager->get(\Magento\Store\Model\GroupFactory::class);
$storeFactory = $objectManager->get(\Magento\Store\Model\StoreFactory::class);

foreach ($countriesConfig as $config) {
    $websiteCode = $config['website'];
    $storeCode = $config['code'];
    $storeName = $config['name'];

    // Crear Website
    try {
        $existingWebsite = $websiteRepository->get($websiteCode);
        echo "Website '$websiteCode' ya existe\n";
        $website = $existingWebsite;
    } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
        $website = $websiteFactory->create();
        $website->setCode($websiteCode);
        $website->setName("Doom {$storeName}");
        $website->setDefaultGroupId(0);
        $website->setIsDefault(0);
        $website->save();
        echo "✓ Website creado: $websiteCode (Doom {$storeName})\n";
    }

    $websiteId = $website->getId();

    // Crear Store Group (uno por website)
    $groupCode = 'doom_' . substr($storeCode, 0, 2);
    $groupCollection = $groupCollectionFactory->create();
    $groupCollection->addFieldToFilter('website_id', $websiteId);
    $existingGroup = $groupCollection->getFirstItem();

    if ($existingGroup->getId()) {
        $group = $existingGroup;
        echo "  Store group ya existe: {$group->getName()}\n";
    } else {
        $group = $groupFactory->create();
        $group->setWebsiteId($websiteId);
        $group->setName($storeName);
        $group->setRootCategoryId($rootCategoryId);
        $group->setCode($groupCode);
        $group->save();
        echo "  ✓ Store group creado: $storeName\n";
    }

    // Crear Store View
    try {
        $existingStore = $storeRepository->get($storeCode);
        if ($existingStore->getWebsiteId() == $websiteId) {
            echo "  Store view '$storeCode' ya existe\n";
        } else {
            echo "  ⚠ Store '$storeCode' existe pero en otro website. Revisar manualmente.\n";
        }
    } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
        $store = $storeFactory->create();
        $store->setCode($storeCode);
        $store->setWebsiteId($websiteId);
        $store->setGroupId($group->getId());
        $store->setName($storeName);
        $store->setSortOrder(0);
        $store->setIsActive(1);
        $store->save();

        $group->setDefaultStoreId($store->getId());
        $group->save();

        echo "  ✓ Store view creado: $storeCode\n";
    }

    echo "\n";
}

// Activar Add Store Code to URLs
$configWriter = $objectManager->get(\Magento\Framework\App\Config\Storage\WriterInterface::class);
$configWriter->save('web/url/use_store', '1', 'default', 0);

// Catalog Price Scope = Website (para que aparezca Base Currency por website)
$configWriter->save('catalog/price/scope', '1', 'default', 0);

// Flush cache
$cacheManager = $objectManager->get(\Magento\Framework\App\Cache\Manager::class);
$cacheManager->flush(['config', 'full_page']);

echo "=== Completado ===\n\n";
echo "URLs:\n";
foreach ($countriesConfig as $c) {
    echo "  https://app.doom.test/{$c['code']}/\n";
}

echo "\nSiguientes pasos:\n";
echo "1. Stores → Configuration → Catalog → Catalog → Price → Catalog Price Scope = Website\n";
echo "2. Para cada website (Doom Argentina, Doom Chile, etc.):\n";
echo "   - Selecciona el scope del website\n";
echo "   - General → Currency Setup → Base Currency = [moneda del país]\n";
echo "3. Ejecutar: php scripts/assign-products-to-websites.php\n";
echo "4. bin/magento indexer:reindex && bin/magento cache:flush\n";
