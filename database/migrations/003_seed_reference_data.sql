INSERT IGNORE INTO roles (name, code, description, created_at) VALUES
('Administrador', 'ADMIN', 'Acceso total al sistema', NOW()),
('Comercial', 'COMERCIAL', 'Clientes, productos y pedidos', NOW()),
('Producción', 'PRODUCCION', 'Órdenes y consumos de producción', NOW()),
('Logística', 'LOGISTICA', 'Entregas, cargas y remitos', NOW());

INSERT IGNORE INTO permissions (code, description) VALUES
('dashboard.view', 'Ver panel principal'),
('clients.manage', 'Administrar clientes'),
('catalog.manage', 'Administrar categorías, productos y recetas'),
('materials.manage', 'Administrar materias primas y stock'),
('orders.manage', 'Crear y confirmar pedidos'),
('production.manage', 'Liberar y completar producción'),
('deliveries.manage', 'Preparar entregas'),
('deliveries.dispatch', 'Confirmar carga física al camión'),
('reports.view', 'Consultar informes'),
('audit.view', 'Consultar auditoría'),
('users.manage', 'Administrar usuarios y permisos');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r CROSS JOIN permissions p WHERE r.code = 'ADMIN';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
ON p.code IN ('dashboard.view', 'clients.manage', 'catalog.manage', 'orders.manage', 'reports.view')
WHERE r.code = 'COMERCIAL';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
ON p.code IN ('dashboard.view', 'catalog.manage', 'materials.manage', 'production.manage')
WHERE r.code = 'PRODUCCION';

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
ON p.code IN ('dashboard.view', 'deliveries.manage', 'deliveries.dispatch', 'reports.view')
WHERE r.code = 'LOGISTICA';

INSERT IGNORE INTO categories (name, display_order, active) VALUES
('EMPANADAS', 1, 1),
('PIZZERIA', 2, 1),
('PASTA FROLAS', 3, 1),
('GALLETITAS Y OTROS', 4, 1),
('PANADERIA', 5, 1),
('FACTURAS', 6, 1),
('TORTAS Y POSTRES', 7, 1),
('MATERIA PRIMA', 8, 1),
('PAN DULCE', 9, 1);

INSERT IGNORE INTO production_sectors (category_id, name, display_order, active)
SELECT id, name, display_order, 1 FROM categories;
