# 库存管理系统数据库设计

基于提供的图片信息构建的MySQL数据库表结构。

## 数据库表结构

### 1. warehouses (仓库信息表)
存储仓库的基本信息，包括自建仓库和供货商仓库。

| 字段名 | 类型 | 说明 |
|--------|------|------|
| warehouse_id | VARCHAR(20) | 仓库编号（主键）|
| warehouse_name | VARCHAR(100) | 仓库名称 |
| warehouse_address | VARCHAR(200) | 仓库地址 |
| warehouse_type | ENUM | 仓库类型（自建仓库/供货商仓库）|

### 2. material_categories (物资分类表)
物资的分类管理，支持多级分类。

| 字段名 | 类型 | 说明 |
|--------|------|------|
| category_id | INT | 分类ID（主键）|
| category_name | VARCHAR(50) | 分类名称 |
| parent_category_id | INT | 父分类ID |

### 3. materials (物资基础信息表)
存储物资的详细信息，包括规格、单位、计量方式等。

| 字段名 | 类型 | 说明 |
|--------|------|------|
| material_id | INT | 物资ID（主键）|
| material_name | VARCHAR(100) | 物资名称 |
| specification | VARCHAR(100) | 规格 |
| unit | VARCHAR(20) | 计量单位 |
| measurement_method | VARCHAR(50) | 计量方式 |
| packaging_method | VARCHAR(50) | 包装方式 |

### 4. inventory_transactions (出入库记录表)
核心业务表，记录所有的出入库操作。

| 字段名 | 类型 | 说明 |
|--------|------|------|
| transaction_id | VARCHAR(50) | 出入库单号（以C开头）|
| transaction_date | DATE | 交易日期 |
| transaction_type | ENUM | 出入库类型（入库/出库）|
| material_id | INT | 物资ID |
| quantity | DECIMAL(10,2) | 数量 |
| unit_price | DECIMAL(10,2) | 单价 |
| total_amount | DECIMAL(12,2) | 合计 |
| warehouse_id | VARCHAR(20) | 仓库编号 |
| supplier_name | VARCHAR(100) | 供货商名称 |
| transport_number | VARCHAR(50) | 运输车号 |

### 5. inventory (库存表)
实时库存统计表。

| 字段名 | 类型 | 说明 |
|--------|------|------|
| inventory_id | INT | 库存ID（主键）|
| material_id | INT | 物资ID |
| warehouse_id | VARCHAR(20) | 仓库编号 |
| current_quantity | DECIMAL(10,2) | 当前库存数量 |
| available_quantity | DECIMAL(10,2) | 可用数量 |

### 6. suppliers (供货商信息表)
供货商基础信息。

### 7. customers (客户信息表)
客户基础信息。

## 数据库特点

1. **编号规则**：
   - 出入库单号以"C"开头，包含年月日+四位序号
   - 仓库编号：10001-10010为自建仓库，20001-20010为供货商仓库

2. **物资管理**：
   - 支持多级分类
   - 详细的规格和计量信息
   - 支持不同的包装方式和计量方式

3. **库存控制**：
   - 实时库存统计
   - 批次号管理
   - 出入库历史跟踪

4. **业务流程**：
   - 完整的出入库流程
   - 运输信息跟踪
   - 运费管理

## 使用方法

1. 导入SQL文件：
```bash
mysql -u username -p < warehouse_database.sql
```

2. 使用数据库：
```sql
USE warehouse_management;
```

3. 查看表结构：
```sql
SHOW TABLES;
DESC table_name;
```

## 示例数据

SQL文件中包含了基于图片信息的示例数据：
- 钢筋类物资（HRB400E系列）
- 仓库信息（物资部总库、雄奈达信等）
- 出入库记录示例