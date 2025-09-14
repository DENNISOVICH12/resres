-- verify_queries.sql
-- 1) Conteos
SELECT COUNT(*) AS usuarios FROM usuarios;
SELECT COUNT(*) AS clientes FROM clientes;
SELECT COUNT(*) AS menu_items FROM menu_items;
SELECT COUNT(*) AS pedidos FROM pedidos;
SELECT COUNT(*) AS detalle_pedido FROM detalle_pedido;

-- 2) Resumen últimos 30 días (similar al dashboard)
SELECT
  COUNT(DISTINCT p.id) AS pedidos,
  COALESCE(SUM(d.precio * d.cantidad), 0) AS total_vendido
FROM pedidos p
LEFT JOIN detalle_pedido d ON d.id_pedido = p.id
WHERE p.fecha >= CURRENT_DATE - INTERVAL '30 day';

-- 3) Top 5 productos más pedidos
SELECT nombre_producto,
       SUM(cantidad) AS total_cant,
       SUM(precio * cantidad) AS total_ventas
FROM detalle_pedido
GROUP BY 1
ORDER BY total_cant DESC
LIMIT 5;
