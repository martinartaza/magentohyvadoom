# Magento + Hyva Theme + Doom Checkout

Este proyecto es una tienda **Magento 2** que utiliza el theme **Hyva** como frontend y tiene una sorpresa especial en el checkout: el clásico juego **DOOM** integrado directamente en la página.

## Descripción

- **Magento 2** como plataforma de ecommerce
- **Hyva Theme** como tema frontend (Alpine.js + Tailwind CSS, sin jQuery)
- **DOOM** jugable dentro del checkout — porque esperar a que cargue el pago no tiene que ser aburrido

## Screenshots

![Screenshot 1](docs/image001.png)

![Screenshot 2](docs/image002.png)

## Requisitos

- PHP 8.1+
- Composer 2
- MySQL 8 / MariaDB 10.4+
- Node.js 18+ (para compilar Hyva/Tailwind)
- Magento 2.4.x

## Instalación

```bash
composer install
bin/magento setup:install ...
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy
```

## Compilar Hyva

```bash
cd app/design/frontend/<Vendor>/<Theme>/web/tailwind
npm install
npm run build-prod
```
