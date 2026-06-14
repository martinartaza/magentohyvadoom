-- Configuración de Street (Address Line 1 y Line 2) para customer_address
-- multiline_count: 1 = solo Line 1, 2 = Line 1 + Line 2, etc.

-- 1. Valor base + forms donde aparece
SELECT 
    ea.attribute_code,
    ea.frontend_label,
    ea.frontend_input,
    cea.multiline_count AS lineas_base,
    GROUP_CONCAT(DISTINCT cfa.form_code ORDER BY cfa.form_code) AS form_codes
FROM eav_attribute ea
JOIN customer_eav_attribute cea ON cea.attribute_id = ea.attribute_id
JOIN eav_entity_type eet ON eet.entity_type_id = ea.entity_type_id
LEFT JOIN customer_form_attribute cfa ON cfa.attribute_id = ea.attribute_id
WHERE eet.entity_type_code = 'customer_address'
  AND ea.attribute_code = 'street'
GROUP BY ea.attribute_id, ea.attribute_code, ea.frontend_label, ea.frontend_input, cea.multiline_count;

-- 2. Overrides por website (si multiline_count difiere por tienda)
SELECT 
    ea.attribute_code,
    sw.code AS website_code,
    sw.name AS website_name,
    ceaw.multiline_count AS lineas_por_website
FROM eav_attribute ea
JOIN customer_eav_attribute_website ceaw ON ceaw.attribute_id = ea.attribute_id
JOIN store_website sw ON sw.website_id = ceaw.website_id
JOIN eav_entity_type eet ON eet.entity_type_id = ea.entity_type_id
WHERE eet.entity_type_code = 'customer_address'
  AND ea.attribute_code = 'street';

-- =============================================================================
-- Configuración de Company para customer_address
-- is_visible: 1 = visible en formularios, 0 = oculto
-- is_required: 1 = obligatorio (puede variar por website)
-- =============================================================================

-- 3. Company: valor base + forms donde aparece
SELECT 
    ea.attribute_code,
    ea.frontend_label,
    ea.frontend_input,
    cea.is_visible AS visible_base,
    cea.sort_order,
    GROUP_CONCAT(DISTINCT cfa.form_code ORDER BY cfa.form_code) AS form_codes
FROM eav_attribute ea
JOIN customer_eav_attribute cea ON cea.attribute_id = ea.attribute_id
JOIN eav_entity_type eet ON eet.entity_type_id = ea.entity_type_id
LEFT JOIN customer_form_attribute cfa ON cfa.attribute_id = ea.attribute_id
WHERE eet.entity_type_code = 'customer_address'
  AND ea.attribute_code = 'company'
GROUP BY ea.attribute_id, ea.attribute_code, ea.frontend_label, ea.frontend_input, cea.is_visible, cea.sort_order;

-- 4. Company: overrides por website (visible, required)
SELECT 
    ea.attribute_code,
    sw.code AS website_code,
    sw.name AS website_name,
    ceaw.is_visible AS visible_por_website,
    ceaw.is_required AS required_por_website
FROM eav_attribute ea
JOIN customer_eav_attribute_website ceaw ON ceaw.attribute_id = ea.attribute_id
JOIN store_website sw ON sw.website_id = ceaw.website_id
JOIN eav_entity_type eet ON eet.entity_type_id = ea.entity_type_id
WHERE eet.entity_type_code = 'customer_address'
  AND ea.attribute_code = 'company';
