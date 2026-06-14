#!/usr/bin/env php
<?php
/**
 * Asigna todos los productos a los websites doom_* (doom_argentina, doom_chile, etc.)
 * Ejecutar: warden env exec php-fpm php scripts/assign-products-to-websites.php
 *
 * Usar después de restructure-websites-per-country.php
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

$websiteCodes = ['doom_argentina', 'doom_chile', 'doom_brasil', 'doom_colombia', 'doom_peru', 'doom_mexico'];

echo "=== Asignando productos a websites por país ===\n\n";

// Obtener todos los productos
$collection = $productCollectionFactory->create();
$collection->addAttributeToSelect('entity_id');
$productIds = $collection->getAllIds();

if (empty($productIds)) {
    echo "No hay productos en el catálogo.\n";
    exit(0);
}

echo "Productos encontrados: " . count($productIds) . "\n\n";

foreach ($websiteCodes as $websiteCode) {
    try {
        $website = $websiteRepository->get($websiteCode);
    } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
        echo "  ⚠ Website '$websiteCode' no existe, omitiendo\n";
        continue;
    }

    $productWebsite->addProducts([$website->getId()], $productIds);
    echo "✓ Productos asignados a $websiteCode\n";
}

echo "\nEjecuta: bin/magento indexer:reindex && bin/magento cache:flush\n";
