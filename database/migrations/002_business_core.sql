CREATE TABLE IF NOT EXISTS audit_log (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    action VARCHAR(120) NOT NULL,
    entity VARCHAR(120) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    old_data LONGTEXT NULL,
    new_data LONGTEXT NULL,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL,
    KEY audit_entity_index (entity, entity_id),
    CONSTRAINT audit_user_fk FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clients (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL,
    business_name VARCHAR(190) NOT NULL,
    trade_name VARCHAR(190) NULL,
    email VARCHAR(190) NULL,
    phone VARCHAR(80) NULL,
    address VARCHAR(255) NULL,
    locality VARCHAR(120) NULL,
    payment_terms VARCHAR(120) NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY clients_code_unique (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    display_order INT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY categories_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS production_sectors (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    display_order INT NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY sectors_category_unique (category_id),
    CONSTRAINT sectors_category_fk FOREIGN KEY (category_id) REFERENCES categories (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(80) NOT NULL,
    name VARCHAR(190) NOT NULL,
    description TEXT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    sector_id BIGINT UNSIGNED NOT NULL,
    sale_unit VARCHAR(30) NOT NULL DEFAULT 'UN',
    base_price DECIMAL(14,2) NOT NULL DEFAULT 0,
    tracks_stock TINYINT(1) NOT NULL DEFAULT 0,
    stock_current DECIMAL(14,3) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY products_sku_unique (sku),
    CONSTRAINT products_category_fk FOREIGN KEY (category_id) REFERENCES categories (id),
    CONSTRAINT products_sector_fk FOREIGN KEY (sector_id) REFERENCES production_sectors (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS raw_materials (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(80) NOT NULL,
    name VARCHAR(190) NOT NULL,
    unit VARCHAR(30) NOT NULL,
    stock_current DECIMAL(14,3) NOT NULL DEFAULT 0,
    stock_minimum DECIMAL(14,3) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY raw_materials_code_unique (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recipes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    version INT NOT NULL DEFAULT 1,
    yield_quantity DECIMAL(14,3) NOT NULL DEFAULT 1,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    UNIQUE KEY recipes_product_version_unique (product_id, version),
    CONSTRAINT recipes_product_fk FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recipe_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    recipe_id BIGINT UNSIGNED NOT NULL,
    raw_material_id BIGINT UNSIGNED NOT NULL,
    quantity DECIMAL(14,3) NOT NULL,
    waste_percent DECIMAL(7,3) NOT NULL DEFAULT 0,
    UNIQUE KEY recipe_items_unique (recipe_id, raw_material_id),
    CONSTRAINT recipe_items_recipe_fk FOREIGN KEY (recipe_id) REFERENCES recipes (id),
    CONSTRAINT recipe_items_material_fk FOREIGN KEY (raw_material_id) REFERENCES raw_materials (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(80) NOT NULL,
    client_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(40) NOT NULL,
    origin VARCHAR(40) NOT NULL DEFAULT 'INTERNO',
    order_date DATE NOT NULL,
    requested_date DATE NULL,
    notes TEXT NULL,
    subtotal DECIMAL(14,2) NOT NULL,
    total DECIMAL(14,2) NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY orders_code_unique (code),
    KEY orders_status_index (status),
    CONSTRAINT orders_client_fk FOREIGN KEY (client_id) REFERENCES clients (id),
    CONSTRAINT orders_user_fk FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    sku VARCHAR(80) NOT NULL,
    description VARCHAR(190) NOT NULL,
    quantity DECIMAL(14,3) NOT NULL,
    unit_price DECIMAL(14,2) NOT NULL,
    subtotal DECIMAL(14,2) NOT NULL,
    produced_quantity DECIMAL(14,3) NOT NULL DEFAULT 0,
    dispatched_quantity DECIMAL(14,3) NOT NULL DEFAULT 0,
    CONSTRAINT order_items_order_fk FOREIGN KEY (order_id) REFERENCES orders (id),
    CONSTRAINT order_items_product_fk FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    previous_status VARCHAR(40) NULL,
    new_status VARCHAR(40) NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    reason VARCHAR(255) NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT history_order_fk FOREIGN KEY (order_id) REFERENCES orders (id),
    CONSTRAINT history_user_fk FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS production_orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(80) NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    sector_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'PENDIENTE',
    planned_date DATE NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    finished_at DATETIME NULL,
    UNIQUE KEY production_orders_code_unique (code),
    UNIQUE KEY production_order_sector_unique (order_id, sector_id),
    CONSTRAINT production_orders_order_fk FOREIGN KEY (order_id) REFERENCES orders (id),
    CONSTRAINT production_orders_sector_fk FOREIGN KEY (sector_id) REFERENCES production_sectors (id),
    CONSTRAINT production_orders_user_fk FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS production_order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    production_order_id BIGINT UNSIGNED NOT NULL,
    order_item_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    recipe_id BIGINT UNSIGNED NOT NULL,
    planned_quantity DECIMAL(14,3) NOT NULL,
    produced_quantity DECIMAL(14,3) NOT NULL DEFAULT 0,
    status VARCHAR(40) NOT NULL DEFAULT 'PENDIENTE',
    CONSTRAINT production_items_order_fk FOREIGN KEY (production_order_id) REFERENCES production_orders (id),
    CONSTRAINT production_items_order_item_fk FOREIGN KEY (order_item_id) REFERENCES order_items (id),
    CONSTRAINT production_items_product_fk FOREIGN KEY (product_id) REFERENCES products (id),
    CONSTRAINT production_items_recipe_fk FOREIGN KEY (recipe_id) REFERENCES recipes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_movements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    item_type VARCHAR(30) NOT NULL,
    product_id BIGINT UNSIGNED NULL,
    raw_material_id BIGINT UNSIGNED NULL,
    movement_type VARCHAR(50) NOT NULL,
    quantity DECIMAL(14,3) NOT NULL,
    reference_type VARCHAR(80) NOT NULL,
    reference_id BIGINT UNSIGNED NOT NULL,
    notes VARCHAR(255) NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    KEY stock_reference_index (reference_type, reference_id),
    CONSTRAINT stock_product_fk FOREIGN KEY (product_id) REFERENCES products (id),
    CONSTRAINT stock_material_fk FOREIGN KEY (raw_material_id) REFERENCES raw_materials (id),
    CONSTRAINT stock_user_fk FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS deliveries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(80) NOT NULL,
    order_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(40) NOT NULL DEFAULT 'PREPARADA',
    scheduled_date DATE NULL,
    loaded_at DATETIME NULL,
    vehicle_route VARCHAR(190) NULL,
    notes TEXT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY deliveries_code_unique (code),
    CONSTRAINT deliveries_order_fk FOREIGN KEY (order_id) REFERENCES orders (id),
    CONSTRAINT deliveries_user_fk FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS delivery_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    delivery_id BIGINT UNSIGNED NOT NULL,
    order_item_id BIGINT UNSIGNED NOT NULL,
    quantity DECIMAL(14,3) NOT NULL,
    UNIQUE KEY delivery_item_unique (delivery_id, order_item_id),
    CONSTRAINT delivery_items_delivery_fk FOREIGN KEY (delivery_id) REFERENCES deliveries (id),
    CONSTRAINT delivery_items_order_item_fk FOREIGN KEY (order_item_id) REFERENCES order_items (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS delivery_notes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(80) NOT NULL,
    delivery_id BIGINT UNSIGNED NOT NULL,
    issued_at DATETIME NOT NULL,
    voided TINYINT(1) NOT NULL DEFAULT 0,
    created_by BIGINT UNSIGNED NOT NULL,
    UNIQUE KEY delivery_notes_number_unique (number),
    UNIQUE KEY delivery_notes_delivery_unique (delivery_id),
    CONSTRAINT notes_delivery_fk FOREIGN KEY (delivery_id) REFERENCES deliveries (id),
    CONSTRAINT notes_user_fk FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

