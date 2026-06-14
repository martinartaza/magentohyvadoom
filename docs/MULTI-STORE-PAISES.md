# Guía: Multi-Store por País (app.doom.test/{pais}/)

## Resumen

**Warden no requiere cambios.** El dominio `app.doom.test` ya está configurado. Magento gestiona el routing internamente usando **Store Codes** en la URL.

Con la configuración correcta tendrás:
- `https://app.doom.test/` → tienda por defecto
- `https://app.doom.test/chile/`
- `https://app.doom.test/argentina/`
- `https://app.doom.test/brasil/`
- `https://app.doom.test/colombia/`
- `https://app.doom.test/peru/`
- `https://app.doom.test/mexico/`

---

## 1. Estructura Magento: 1 Website por país

**Importante:** Cada país tiene su propio Website para poder configurar Base Currency distinta (ARS, CLP, BRL, etc.). Magento solo permite Base Currency por Website, no por Store View.

| País      | Website       | Store    | Store View | Store Code | Moneda |
|-----------|---------------|----------|------------|------------|--------|
| Argentina | doom_argentina| Argentina| Argentina  | argentina  | ARS    |
| Chile     | doom_chile    | Chile    | Chile      | chile      | CLP    |
| Brasil    | doom_brasil   | Brasil   | Brasil     | brasil     | BRL    |
| Colombia  | doom_colombia | Colombia | Colombia   | colombia   | COP    |
| Perú      | doom_peru     | Perú     | Perú       | peru       | PEN    |
| México    | doom_mexico   | México   | México     | mexico     | MXN    |

---

## 2. Crear las tiendas (1 Website por país)

### Script de reestructuración

Si ya tenías `doom_latam` con varios stores, usa este script para migrar a 1 website por país:

```bash
warden env exec php-fpm php scripts/restructure-websites-per-country.php
```

El script:
1. Elimina el website `doom_latam` y sus stores
2. Crea 6 websites: doom_argentina, doom_chile, doom_brasil, doom_colombia, doom_peru, doom_mexico
3. Cada website tiene 1 Store Group y 1 Store View
4. Configura Catalog Price Scope = Website (para que aparezca Base Currency por website)

### Asignar productos a todos los websites

```bash
warden env exec php-fpm php scripts/assign-products-to-websites.php
```

Luego: `bin/magento indexer:reindex` y `bin/magento cache:flush`.

### Configurar Base Currency por website

1. **Stores → Configuration** → scope **Default Config** → **Catalog** → **Catalog** → **Price** → Catalog Price Scope = **Website**
2. Para cada país: selecciona el scope del website (Doom Argentina, Doom Chile, etc.)
3. **General → Currency Setup → Base Currency** = moneda del país (ARS, CLP, BRL, etc.)

### Opción manual: Crear en Admin (Stores → All Stores)

1. **Stores → All Stores**
2. **Create Website**: nombre "Doom LATAM", code `doom_latam`
3. Para cada país, **Create Store** dentro del website
4. Para cada store, **Create Store View** con el **Store Code** exacto: `chile`, `argentina`, `brasil`, etc.

### Opción B: Script SQL (ejecutar en MySQL)

```sql
-- Crear website
INSERT INTO store_website (website_id, code, name, sort_order, default_group_id, is_default)
VALUES (2, 'doom_latam', 'Doom LATAM', 0, 2, 0);

-- Crear stores (cada uno con su store group)
INSERT INTO store_group (group_id, website_id, name, root_category_id, default_store_id, code)
VALUES 
  (2, 2, 'Chile', 2, 0, 'doom_cl'),
  (3, 2, 'Argentina', 2, 0, 'doom_ar'),
  (4, 2, 'Brasil', 2, 0, 'doom_br'),
  (5, 2, 'Colombia', 2, 0, 'doom_co'),
  (6, 2, 'Perú', 2, 0, 'doom_pe'),
  (7, 2, 'México', 2, 0, 'doom_mx');

-- Obtener IDs: SELECT * FROM store_group WHERE website_id=2;
-- Luego crear store_views (ajustar group_id según los IDs generados)
INSERT INTO store (store_id, code, website_id, group_id, name, sort_order, is_active)
VALUES 
  (2, 'chile', 2, 2, 'Chile', 0, 1),
  (3, 'argentina', 2, 3, 'Argentina', 0, 1),
  (4, 'brasil', 2, 4, 'Brasil', 0, 1),
  (5, 'colombia', 2, 5, 'Colombia', 0, 1),
  (6, 'peru', 2, 6, 'Perú', 0, 1),
  (7, 'mexico', 2, 7, 'México', 0, 1);

-- Actualizar default_store_id en store_group
UPDATE store_group SET default_store_id = (SELECT store_id FROM store WHERE code = 'chile' AND group_id = 2) WHERE group_id = 2;
-- (repetir para cada group_id)
```

**Nota:** Los IDs (2, 3, 4...) pueden variar. Verifica con `SELECT * FROM store_website` y `SELECT * FROM store_group` antes de insertar.

---

## 3. Configuración de URLs

**Stores → Configuration → General → Web → URL Options**

- **Add Store Code to URLs**: `Yes`
- **Store Code**: (dejar vacío para la tienda por defecto, o configurar por store view)

Guarda y limpia caché: `warden env exec php-fpm bin/magento cache:flush`

---

## 4. Moneda por país

**Stores → Configuration** (seleccionar el **Store View** del país) → **General → Currency Setup**

| País      | Base Currency | Allowed Currencies |
|-----------|---------------|--------------------|
| Chile     | CLP           | CLP                |
| Argentina | ARS           | ARS                |
| Brasil    | BRL           | BRL                |
| Colombia  | COP           | COP                |
| Perú      | PEN           | PEN                |
| México    | MXN           | MXN                |

---

## 5. Términos y condiciones en checkout

El checkout muestra un checkbox "Acepto términos y condiciones" antes del botón Place Order. Configuración:

1. **Stores → Configuration → Sales → Checkout** → **Enable Terms and Conditions** = Yes
2. **Stores → Terms and Conditions** (menú: Stores → Settings → Terms and Conditions)
   - Crear o editar un acuerdo
   - **Checkbox Text**: texto del checkbox, puede incluir HTML y enlaces, ej. `Acepto los <a href="/terminos" target="_blank">términos y condiciones</a>`
   - **Display Mode**: "Manually" (requiere que el usuario marque el checkbox)
   - **Content**: texto completo de los términos (o enlace a CMS page)
   - **Store View**: asignar al menos un store (o "All Store Views"). Si no se asigna, el checkbox no aparece.
   - Verificar en BD: `SELECT * FROM checkout_agreement_store` debe tener filas para agreement_id y store_id

---

## 6. Métodos de pago por país

### MercadoPago (site_id por país)

El módulo MercadoPago usa `site_id` para mostrar solo los métodos del país:

| País      | site_id | Métodos disponibles en MP        |
|-----------|---------|----------------------------------|
| Chile     | MLC     | Webpay (Transbank)               |
| Argentina | MLA     | Checkout Pro, tarjetas, etc.     |
| Brasil    | MLB     | **PIX**                          |
| Colombia  | MCO     | PSE                              |
| Perú      | MPE     | **Yape**                         |

**Importante:** MercadoPago **no tiene** site_id para México. Para ese país necesitarás otros gateways (OXXO, SPEI, etc.).

### Resumen por país

| País      | Método principal      | Módulo / Gateway                    |
|-----------|------------------------|-------------------------------------|
| Chile     | Transbank Webpay       | Transbank_Webpay + MercadoPago MLC  |
| Argentina | MercadoPago            | MercadoPago MLA                     |
| Brasil    | PIX                    | MercadoPago MLB                     |
| Colombia  | PSE (MercadoPago)        | MercadoPago MCO – Pagos Seguros en Línea                       |
| Perú      | Yape                   | MercadoPago MPE                     |
| México    | OXXO, SPEI             | Efecty es de **Colombia**. En México: OXXO, SPEI, PayPal, MercadoPago |

### Sobre Efecty

**Efecty** es un método de pago en efectivo usado principalmente en **Colombia** (no en México). Si lo recuerdas de Magento 1.9, probablemente era para Colombia. En México los equivalentes son **OXXO** (pago en tiendas OXXO) y **SPEI** (transferencia bancaria).

---

## 5b. Checklist Transbank (Chile)

Transbank **solo funciona con CLP**. Si no aparece en el checkout de Chile:

1. **Moneda base = CLP**
   - Stores → Configuration → **[Store View: Chile]** → General → Currency Setup
   - Base Currency = **Chilean Peso (CLP)**
   - Allowed Currencies = **CLP**

2. **Transbank habilitado para Chile**
   - Stores → Configuration → **[Store View: Chile]** → Sales → Payment Methods
   - **Webpay Plus** → Enabled = **Yes**
   - (Opcional) Oneclick → Enabled = Yes si lo usas

3. **Quote en la tienda Chile**
   - El carrito debe haberse creado en `app.doom.test/chile/`
   - Si añadiste productos en Argentina y luego entraste a Chile, el quote puede seguir en ARS
   - **Solución:** Vacía el carrito, entra a `app.doom.test/chile/`, añade productos de nuevo y ve al checkout

4. **Credenciales** (para pruebas)
   - Environment = Integration
   - Commerce Code y API Key de Transbank (modo integración)

---

## 7. Configurar MercadoPago por Store View

En **Stores → Configuration** → selecciona el Store View (ej. Brasil) → **Sales → Payment Methods → Mercado Pago**:

- **Site ID**: `MLB` para Brasil, `MPE` para Perú, `MLC` para Chile, `MLA` para Argentina, `MCO` para Colombia
- Credenciales (Public Key, Access Token) según la cuenta de MercadoPago del país

---

## 8. Verificación

1. `https://app.doom.test/chile/` → debe cargar la tienda Chile (CLP, Transbank)
2. `https://app.doom.test/brasil/` → tienda Brasil (BRL, PIX)
3. `https://app.doom.test/colombia/` → tienda Colombia (COP, PSE)
4. `https://app.doom.test/peru/` → tienda Perú (PEN, Yape)

---

## 9. Comandos útiles

```bash
# Entrar al contenedor
warden env exec php-fpm bash

# Ver stores
bin/magento store:list

# Limpiar caché
bin/magento cache:flush

# Reindexar (si cambias categorías/websites)
bin/magento indexer:reindex
```

---

## 10. México – Opciones de pago

### México
- **OXXO**: pago en tiendas OXXO (hay extensiones de terceros).
- **SPEI**: transferencia interbancaria (varias pasarelas lo ofrecen).
- **MercadoPago México**: sí opera, pero con otros métodos (tarjetas, etc.).
