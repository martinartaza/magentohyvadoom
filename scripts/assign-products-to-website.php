#!/usr/bin/env php
<?php
/**
 * Asigna todos los productos del website base al website doom_latam
 * Ejecutar: warden env exec php-fpm php scripts/assign-products-to-website.php
 *
 * Los productos solo se muestran en un website si están asignados a él.
 * Por defecto están solo en el website principal (ID 1).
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
$productWebsite = $objectManager->get(\Magento\Catalog\Model\Product\Website::class);
$productCollectionFactory = $objectManager->get(\Magento\Catalog\Model\ResourceModel\Product\CollectionFactory::class);

$websiteCode = 'doom_latam';

echo "=== Asignando productos al website $websiteCode ===\n\n";

try {
    $website = $websiteRepository->get($websiteCode);
} catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
    echo "ERROR: El website '$websiteCode' no existe. Ejecuta primero create-stores-latam.php\n";
    exit(1);
}

$targetWebsiteId = $website->getId();
echo "Website ID: $targetWebsiteId\n";

// Obtener todos los productos del catálogo
$collection = $productCollectionFactory->create();
$collection->addAttributeToSelect('entity_id');
$productIds = $collection->getAllIds();

if (empty($productIds)) {
    echo "No hay productos en el catálogo. ¿Tienes productos creados?\n";
    exit(0);
}

echo "Productos encontrados: " . count($productIds) . "\n";

// Asignar al website doom_latam
$productWebsite->addProducts([$targetWebsiteId], $productIds);

echo "✓ Productos asignados al website $websiteCode\n\n";

echo "Ejecuta reindex y cache flush:\n";
echo "  warden env exec php-fpm bin/magento indexer:reindex\n";
echo "  warden env exec php-fpm bin/magento cache:flush\n";
