# Pendientes - Checkout Hyva + MercadoPago

## Contexto actual

- **Check / Money Order**: Habilitado, funciona.
- **Mercado Pago (Checkout Pro)**: Funciona, redirige a MP.
- **Pagos sin Tarjeta de Mercado Pago (Checkout Credits)**: Funciona, redirige a MP.
- **Métodos con formulario** (PIX, PSE, Webpay, Offline, Yape): Aparecen si están habilitados; el formulario se carga al seleccionarlos.

## Mapeo Admin → Código de método (MercadoPago)

| Nombre en Admin | Código | Tipo | Soporte Hyva |
|-----------------|--------|------|--------------|
| Checkout Pro | `mercadopago_adbpayment_checkout_pro` | Redirect | ✅ |
| Meses sin Tarjeta / Up to 12 installments without card | `mercadopago_adbpayment_checkout_credits` | Redirect | ✅ |
| **Checkout Transparent** (grupo) | — | — | — |
| ↳ Credit and debit cards | `mercadopago_adbpayment_cc` | Form (tarjeta) | ❌ Sin renderer |
| ↳ PIX | `mercadopago_adbpayment_pix` | Form (documento) | ✅ |
| ↳ Offline Payments | `mercadopago_adbpayment_payment_methods_off` | Form (documento) | ✅ |
| ↳ PSE | `mercadopago_adbpayment_pse` | Form (documento) | ✅ |
| ↳ Webpay | `mercadopago_adbpayment_webpay` | Form (documento) | ✅ |
| ↳ Payment with two cards | `mercadopago_adbpayment_twocc` | Form (tarjeta) | ❌ Sin renderer |
| ↳ Yape | `mercadopago_adbpayment_yape` | Form (documento) | ✅ |

**Restricciones por país (SDK MP):** PIX (MLB), PSE (MCO), Webpay (MLC), Yape (MPE). Solo aparecen si el site_id de la tienda coincide.

---

## 1. Mostrar total junto a cada método de pago ✅

**Estado:** Implementado.

**Módulo:** CheckoutHyvaTheme (base) + posible extensión en CheckoutMercadoPago si el total varía por método.

**Objetivo:** Mostrar el total alineado a la derecha junto a cada método:
```
( * ) Check / Money Order                    $ 105
(   ) Mercado Pago                            $ 105
(   ) PayPal                                 $ 110
```

El total = subtotal + shipping seleccionado (+ posible ajuste por método de pago).

**Implementado en:**
- `Controller/Payment/Methods.php` – `collectTotals()` en quote, `total` (grand total) por método.
- `view/frontend/templates/checkout/checkout.phtml` – `formatPrice(method.total)` alineado a la derecha con `flex-1` y `shrink-0`.

---

## 2. Mini cart en checkout ✅

**Estado:** Implementado.

**Módulo:** CheckoutHyvaTheme.

**Objetivo:** Reutilizar el cart drawer de Hyva (el mismo que homepage, PLP, PDP).
- Listar productos del carrito.
- Al presionar Place Order, el usuario ya eligió shipping (con costo) y método de pago (con total).
- Menos código a mantener: usar el minicart nativo de Hyva.

**Situación actual:** La página de checkout usa `layout="checkout"`, que es minimal (solo logo, sin header completo). El cart drawer de Hyva está en el header, que NO se renderiza en checkout.

**Propuesta (Opción A - reutilizar cart drawer de Hyva):**
1. Cambiar el layout del checkout a `default` (o `1column`) para que se renderice el header completo con el cart drawer.
2. El cart drawer ya lista productos y subtotal; el total con shipping se ve en la selección de método de pago (punto 1).
3. Añadir un enlace/botón "Ver carrito" en el checkout que abra el cart drawer (`toggle-cart`), para que el usuario pueda ver los productos sin depender del icono del header (si el header queda visible).

**Implementado en (solo módulo, sin tema):**
- `checkout_index_index.xml`: reemplaza checkout.header.wrapper por header-content completo (logo, search, compare, cart-drawer, topmenu). Usa los mismos templates de Hyva. Magento_Customer añade customer y authentication-popup a header-content.

---

## 3. Total por método de pago (surcharge/fees) ✅

**Estado:** El módulo base ya lo soporta.

**Contexto:** Algunos métodos de pago pueden alterar el total (ej. PayPal +3%, tarjeta +$2). En Magento esto se hace con Total Collectors (extensiones como Fooman Surcharge, Mirasvit, etc.).

**Implementado en:** `Controller/Payment/Methods.php` – para cada método se asigna temporalmente al quote, se ejecuta `collectTotals()` y se obtiene el `grand_total`. Así cualquier Total Collector que añada cargos según el método de pago se refleja automáticamente en el total mostrado.

---

## 4. Error `formHtml is not defined` ✅

**Estado:** Resuelto con componente genérico.

**Solución:** El módulo base proporciona `artazaPaymentForm` (payment-form.js) y bloque/template genérico. Scope y expresiones seguros.

---

## 5. Hacer aparecer el formulario ✅

**Estado:** Implementado.

**Módulo base (CheckoutHyvaTheme):**
- `js/payment-form.js` – componente Alpine genérico `artazaPaymentForm(config)`
- `Block/Checkout/Payment/Form.php` – bloque abstracto con `getFormFetchUrl()` y `getMethodPrefix()`
- `templates/checkout/payment/form.phtml` – template genérico

**Módulo MercadoPago (ejemplo para futuros módulos):**
- Extiende `Artaza\CheckoutHyvaTheme\Block\Checkout\Payment\Form`
- Implementa `getFormFetchUrl()` y `getMethodPrefix()`
- Usa template base `Artaza_CheckoutHyvaTheme::checkout/payment/form.phtml`

**Para crear un nuevo módulo de pago (TransBank, etc.):**
1. Block que extienda `Artaza\CheckoutHyvaTheme\Block\Checkout\Payment\Form`
2. Implementar `getFormFetchUrl()` (URL que devuelve `{ success, html }` con `?method_code=XXX`)
3. Implementar `getMethodPrefix()` (ej. `'transbank'` o `['transbank', 'webpay']`)
4. Layout: block hijo de `artaza.checkout.shipping` con template base
5. Controller que devuelva el HTML del formulario vía AJAX

---

## Reversiones posibles

- **CheckoutHyvaTheme:** Methods, checkout.phtml, checkout.js, payment-form.js, Block/Checkout/Payment/Form, payment form template.
- **CheckoutMercadoPago:** Observer PaymentMethods, PlacePlugin, events.xml, Block/Payment/Form (extiende base).
