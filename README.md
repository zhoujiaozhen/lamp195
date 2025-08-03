# 考勤规则配置系统

## 概述

本系统实现了支持不同班组打卡方式的考勤规则配置功能，支持：
- **3次打卡模式**：早班、中班、晚班各一次
- **4次打卡模式**：早晚各一次，中午两次（上班+下班）
- 灵活的时间区间设置
- 不同设备使用不同规则
- JSON格式存储配置

## 文件结构

```
attendance_system/
├── attendance_config.php       # 配置类和验证逻辑
├── attendance_controller.php   # 控制器（config方法和验证方法）
├── attendance_config.html      # 前端配置页面
├── usage_examples.php          # 使用示例和数据库结构
└── README.md                   # 说明文档
```

## JSON数据格式设计

### 配置结构说明

```json
{
  "punch_mode": 3,              // 打卡模式：3=三次打卡，4=四次打卡
  "group_name": "标准班组",      // 班组名称
  "rules": [                    // 打卡规则数组
    {
      "type": "morning",        // 打卡类型标识
      "name": "早班",           // 显示名称
      "start_time": "08:00",    // 开始时间
      "end_time": "09:00",      // 结束时间
      "required": true          // 是否必须打卡
    }
  ],
  "tolerance_minutes": 15,      // 容错时间（分钟）
  "created_at": "2024-01-01 00:00:00",
  "updated_at": "2024-01-01 00:00:00"
}
```

### 三次打卡模式

```json
{
  "punch_mode": 3,
  "group_name": "标准班组（三次打卡）",
  "rules": [
    {
      "type": "morning",
      "name": "早班",
      "start_time": "08:00",
      "end_time": "09:00",
      "required": true
    },
    {
      "type": "afternoon",
      "name": "中班",
      "start_time": "13:00",
      "end_time": "14:00",
      "required": true
    },
    {
      "type": "overtime",
      "name": "晚班",
      "start_time": "18:00",
      "end_time": "19:00",
      "required": true
    }
  ],
  "tolerance_minutes": 15
}
```

### 四次打卡模式

```json
{
  "punch_mode": 4,
  "group_name": "标准班组（四次打卡）",
  "rules": [
    {
      "type": "morning_in",
      "name": "早班上班",
      "start_time": "08:00",
      "end_time": "09:00",
      "required": true
    },
    {
      "type": "noon_out",
      "name": "中午下班",
      "start_time": "12:00",
      "end_time": "12:30",
      "required": true
    },
    {
      "type": "noon_in",
      "name": "中午上班",
      "start_time": "13:30",
      "end_time": "14:00",
      "required": true
    },
    {
      "type": "evening_out",
      "name": "晚班下班",
      "start_time": "18:00",
      "end_time": "19:00",
      "required": true
    }
  ],
  "tolerance_minutes": 15
}
```

## 核心功能

### 1. 配置管理（AttendanceConfig类）

- `getThreePunchConfig()` - 获取3次打卡默认配置
- `getFourPunchConfig()` - 获取4次打卡默认配置
- `validateConfig($config)` - 验证配置数据格式

### 2. 控制器功能（AttendanceController类）

- `config()` - 配置页面处理（GET/POST）
- `checkUserWorkRecords()` - 打卡验证逻辑
- `validatePunchSequence()` - 打卡顺序验证
- `getPresetConfigs()` - 获取预设配置
- `copyConfigToDevice()` - 复制配置到特定设备

### 3. 前端界面

- 现代化的响应式设计
- 支持3次/4次打卡模式切换
- 可视化时间设置界面
- 实时配置验证
- 预设模板快速加载

## 存储方案

### 配置存储

配置数据存储在 `sysdata` 表中，键名规则：

- 全局配置：`pda_config`
- 设备专用配置：`pda_config_{device_sn}`
- 部门配置：`pda_config_{department_name}`

### 数据库表结构

#### 1. 考勤记录表

```sql
CREATE TABLE `company_user_work_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `work_date` date NOT NULL COMMENT '工作日期',
  `work_type` varchar(50) NOT NULL COMMENT '打卡类型',
  `punch_time` datetime NOT NULL COMMENT '打卡时间',
  `device_sn` varchar(100) DEFAULT NULL COMMENT '设备序列号',
  `punch_mode` tinyint(1) DEFAULT 3 COMMENT '打卡模式（3或4）',
  `is_late` tinyint(1) DEFAULT 0 COMMENT '是否迟到',
  `minutes_diff` int(11) DEFAULT 0 COMMENT '时间差异（分钟）',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_date_type` (`user_id`,`work_date`,`work_type`)
);
```

#### 2. 用户班组关联表（可选）

```sql
CREATE TABLE `company_user_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `group_name` varchar(100) NOT NULL COMMENT '班组名称',
  `config_key` varchar(100) NOT NULL COMMENT '配置键名',
  `start_date` date NOT NULL COMMENT '生效开始日期',
  `end_date` date DEFAULT NULL COMMENT '生效结束日期',
  `is_active` tinyint(1) DEFAULT 1 COMMENT '是否启用',
  PRIMARY KEY (`id`)
);
```

## 使用示例

### 1. 创建部门规则

```php
// 生产部门 - 3次打卡，早班提前
$config = AttendanceConfig::getThreePunchConfig();
$config['group_name'] = '生产部门';
$config['rules'][0]['start_time'] = '07:00';
sysdata('pda_config_production', json_encode($config));

// 办公部门 - 4次打卡
$config = AttendanceConfig::getFourPunchConfig();
$config['group_name'] = '办公部门';
sysdata('pda_config_office', json_encode($config));
```

### 2. 设备专用规则

```php
// 大门设备使用更严格的规则
$deviceSn = 'GATE001';
$config = AttendanceConfig::getFourPunchConfig();
$config['tolerance_minutes'] = 5;  // 更严格的容错时间
sysdata('pda_config_' . $deviceSn, json_encode($config));
```

### 3. 获取用户适用规则

```php
function getUserAttendanceRule($userId, $deviceSn = null) {
    // 优先级：用户班组 > 设备配置 > 全局配置 > 默认配置
    $configKey = 'pda_config';
    if ($deviceSn) {
        $configKey = 'pda_config_' . $deviceSn;
    }
    
    $config = json_decode(sysdata($configKey) ?: '', true);
    if (empty($config)) {
        $config = AttendanceConfig::getThreePunchConfig();
    }
    
    return $config;
}
```

## 设备规则下发

修改后的设备规则下发格式：

```php
$sendData = [
    "cmd" => "addPassRule",
    "device_sns" => $device_sns,
    "rule" => [
        [
            "id" => "1",
            "rule_name" => $config['group_name'] . "_V" . time(),
            "version" => time(),
            "punch_mode" => $config['punch_mode'],  // 新增：打卡模式
            "weekday" => [
                [
                    "day" => [1,2,3,4,5,6,7],
                    "valid_cycle" => [
                        [
                            "start_time" => "08:00",
                            "end_time" => "09:00"
                        ],
                        // ... 其他时间段
                    ]
                ]
            ]
        ]
    ]
];
```

## 验证逻辑

### 打卡时间验证

1. 获取当前时间和设备配置
2. 根据当前时间匹配对应的打卡规则
3. 检查是否已经打过相同类型的卡
4. 验证打卡顺序（4次打卡模式）
5. 记录打卡信息

### 顺序验证（4次打卡）

四次打卡模式要求按顺序进行：
1. morning_in（早班上班）
2. noon_out（中午下班）
3. noon_in（中午上班）
4. evening_out（晚班下班）

## 扩展功能

### 1. 节假日支持

```json
{
  "holiday_rules": {
    "enabled": true,
    "holidays": ["2024-01-01", "2024-02-10"],
    "holiday_punch_mode": 0  // 0=不打卡，3=三次，4=四次
  }
}
```

### 2. 弹性工作时间

```json
{
  "flexible_rules": {
    "enabled": true,
    "min_work_hours": 8,
    "core_time": {
      "start": "10:00",
      "end": "15:00"
    }
  }
}
```

### 3. 地理位置验证

```json
{
  "location_rules": {
    "enabled": true,
    "allowed_locations": [
      {
        "name": "总部大楼",
        "latitude": 39.9042,
        "longitude": 116.4074,
        "radius": 100
      }
    ]
  }
}
```

## API接口

### GET /attendance/config
获取当前配置

### POST /attendance/config
保存配置

### GET /attendance/presets
获取预设配置模板

### POST /attendance/copy-to-device
复制配置到特定设备

## 注意事项

1. **配置验证**：保存前必须验证配置格式的正确性
2. **时间格式**：使用 HH:MM 格式（24小时制）
3. **设备同步**：配置修改后需要同步到对应设备
4. **数据备份**：重要配置修改前建议备份
5. **权限控制**：配置修改应该有适当的权限控制

## 更新日志

- v1.0.0 - 初始版本，支持3次和4次打卡模式
- 支持设备专用配置
- 提供现代化的Web配置界面
- 完整的数据验证和错误处理