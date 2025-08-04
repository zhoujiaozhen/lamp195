-- 库存管理系统数据库表结构
-- 基于提供的图片信息构建

-- 创建数据库
CREATE DATABASE IF NOT EXISTS warehouse_management DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE warehouse_management;

-- 1. 仓库信息表
CREATE TABLE warehouses (
    warehouse_id VARCHAR(20) PRIMARY KEY COMMENT '仓库编号',
    warehouse_name VARCHAR(100) NOT NULL COMMENT '仓库名称',
    warehouse_address VARCHAR(200) COMMENT '仓库地址',
    warehouse_type ENUM('自建仓库', '供货商仓库') DEFAULT '自建仓库' COMMENT '仓库类型',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    status ENUM('启用', '禁用') DEFAULT '启用' COMMENT '状态'
) COMMENT='仓库信息表';

-- 2. 物资分类表
CREATE TABLE material_categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY COMMENT '分类ID',
    category_name VARCHAR(50) NOT NULL COMMENT '分类名称',
    parent_category_id INT DEFAULT NULL COMMENT '父分类ID',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    FOREIGN KEY (parent_category_id) REFERENCES material_categories(category_id)
) COMMENT='物资分类表';

-- 3. 物资基础信息表
CREATE TABLE materials (
    material_id INT AUTO_INCREMENT PRIMARY KEY COMMENT '物资ID',
    material_name VARCHAR(100) NOT NULL COMMENT '物资名称',
    category_id INT COMMENT '分类ID',
    brand VARCHAR(50) COMMENT '制造商/品牌',
    specification VARCHAR(100) COMMENT '规格',
    unit VARCHAR(20) NOT NULL COMMENT '计量单位',
    measurement_method VARCHAR(50) COMMENT '计量方式',
    packaging_method VARCHAR(50) COMMENT '包装方式',
    package_quantity DECIMAL(10,2) COMMENT '包装数量',
    unit_price DECIMAL(10,2) COMMENT '单价',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    status ENUM('启用', '禁用') DEFAULT '启用' COMMENT '状态',
    FOREIGN KEY (category_id) REFERENCES material_categories(category_id),
    INDEX idx_material_name (material_name),
    INDEX idx_category (category_id)
) COMMENT='物资基础信息表';

-- 4. 供货商信息表
CREATE TABLE suppliers (
    supplier_id INT AUTO_INCREMENT PRIMARY KEY COMMENT '供货商ID',
    supplier_name VARCHAR(100) NOT NULL COMMENT '供货商名称',
    contact_person VARCHAR(50) COMMENT '联系人',
    phone VARCHAR(20) COMMENT '电话',
    address VARCHAR(200) COMMENT '地址',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    status ENUM('启用', '禁用') DEFAULT '启用' COMMENT '状态'
) COMMENT='供货商信息表';

-- 5. 客户信息表
CREATE TABLE customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY COMMENT '客户ID',
    customer_name VARCHAR(100) NOT NULL COMMENT '客户名称',
    contact_person VARCHAR(50) COMMENT '联系人',
    phone VARCHAR(20) COMMENT '电话',
    address VARCHAR(200) COMMENT '地址',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    status ENUM('启用', '禁用') DEFAULT '启用' COMMENT '状态'
) COMMENT='客户信息表';

-- 6. 出入库记录表
CREATE TABLE inventory_transactions (
    transaction_id VARCHAR(50) PRIMARY KEY COMMENT '出入库单号（以C开头）',
    transaction_date DATE NOT NULL COMMENT '日期（年级+月份+日期+四位当日序号）',
    supplier_name VARCHAR(100) COMMENT '供货商名称',
    customer_name VARCHAR(100) COMMENT '客户名称',
    transaction_type ENUM('入库', '出库') NOT NULL COMMENT '出入库类型',
    material_id INT NOT NULL COMMENT '物资ID',
    material_name VARCHAR(100) NOT NULL COMMENT '物资名称',
    specification VARCHAR(100) COMMENT '规格',
    unit VARCHAR(20) NOT NULL COMMENT '计量单位',
    quantity DECIMAL(10,2) NOT NULL COMMENT '数量',
    unit_price DECIMAL(10,2) COMMENT '单价',
    total_amount DECIMAL(12,2) COMMENT '合计',
    warehouse_id VARCHAR(20) NOT NULL COMMENT '仓库编号',
    warehouse_name VARCHAR(100) COMMENT '仓库名称',
    batch_number VARCHAR(50) COMMENT '物资批次号',
    transport_number VARCHAR(50) COMMENT '运输车号',
    transport_person VARCHAR(50) COMMENT '运输人',
    operator VARCHAR(50) COMMENT '制单人',
    has_freight ENUM('是', '否') DEFAULT '否' COMMENT '是否有运费',
    freight_amount DECIMAL(10,2) DEFAULT 0 COMMENT '运费',
    remarks TEXT COMMENT '备注',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    status ENUM('待审核', '已审核', '已取消') DEFAULT '待审核' COMMENT '状态',
    FOREIGN KEY (material_id) REFERENCES materials(material_id),
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(warehouse_id),
    INDEX idx_transaction_date (transaction_date),
    INDEX idx_transaction_type (transaction_type),
    INDEX idx_material (material_id),
    INDEX idx_warehouse (warehouse_id)
) COMMENT='出入库记录表';

-- 7. 库存表
CREATE TABLE inventory (
    inventory_id INT AUTO_INCREMENT PRIMARY KEY COMMENT '库存ID',
    material_id INT NOT NULL COMMENT '物资ID',
    warehouse_id VARCHAR(20) NOT NULL COMMENT '仓库编号',
    batch_number VARCHAR(50) COMMENT '批次号',
    current_quantity DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '当前库存数量',
    reserved_quantity DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '预留数量',
    available_quantity DECIMAL(10,2) NOT NULL DEFAULT 0 COMMENT '可用数量',
    unit_price DECIMAL(10,2) COMMENT '单价',
    last_in_date DATE COMMENT '最后入库日期',
    last_out_date DATE COMMENT '最后出库日期',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    FOREIGN KEY (material_id) REFERENCES materials(material_id),
    FOREIGN KEY (warehouse_id) REFERENCES warehouses(warehouse_id),
    UNIQUE KEY uk_material_warehouse_batch (material_id, warehouse_id, batch_number),
    INDEX idx_material_warehouse (material_id, warehouse_id)
) COMMENT='库存表';

-- 插入示例数据

-- 插入仓库信息
INSERT INTO warehouses (warehouse_id, warehouse_name, warehouse_address, warehouse_type) VALUES
('10001', '物资部总库', '试马镇胜利亮厂公司院内', '自建仓库'),
('10002', '', '', '自建仓库'),
('10003', '', '', '自建仓库'),
('10004', '', '', '自建仓库'),
('10005', '', '', '自建仓库'),
('10006', '', '', '自建仓库'),
('10007', '', '', '自建仓库'),
('10008', '', '', '自建仓库'),
('10009', '', '', '自建仓库'),
('10010', '', '', '自建仓库'),
('20001', '雄奈达信', '北京库', '供货商仓库'),
('20002', '', '', '供货商仓库'),
('20003', '', '', '供货商仓库'),
('20004', '', '', '供货商仓库'),
('20005', '', '', '供货商仓库'),
('20006', '', '', '供货商仓库'),
('20007', '', '', '供货商仓库'),
('20008', '', '', '供货商仓库'),
('20009', '', '', '供货商仓库'),
('20010', '', '', '供货商仓库');

-- 插入物资分类
INSERT INTO material_categories (category_name, parent_category_id) VALUES
('钢筋类', NULL),
('建材类', NULL),
('设备类', NULL);

-- 插入物资信息（钢筋类示例）
INSERT INTO materials (material_name, category_id, specification, unit, measurement_method, packaging_method) VALUES
('螺纹钢', 1, 'HRB400E/12', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/14', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/16', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/18', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/20', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/22', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/24', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/26', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/28', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/30', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/32', '吨', '理论计重', '捆'),
('螺纹钢', 1, 'HRB400E/34', '吨', '理论计重', '捆');

-- 插入示例出入库记录
INSERT INTO inventory_transactions (
    transaction_id, transaction_date, supplier_name, transaction_type, 
    material_id, material_name, specification, unit, quantity, 
    unit_price, total_amount, warehouse_id, warehouse_name, operator
) VALUES
('C20250103001', '2025-01-03', '燕江宝盛', '入库', 1, '螺纹钢', 'HRB400E/28', '吨', 39.156, 3980, 155860.88, '20001', '雄奈达信', '系统管理员'),
('C20250103002', '2025-01-03', '燕江宝盛', '入库', 2, '螺纹钢', 'HRB400E/28', '吨', 41.25, 3980, 164175.00, '20001', '雄奈达信', '系统管理员'),
('C20250103003', '2025-01-03', '燕江宝盛', '入库', 3, '螺纹钢', 'HRB400E/28', '吨', 39.156, 3980, 155860.88, '20001', '雄奈达信', '系统管理员'),
('C20250103004', '2025-01-03', '燕江宝盛', '入库', 4, '螺纹钢', 'C1004', '吨', 39.156, 3980, 155860.88, '20001', '雄奈达信', '系统管理员');