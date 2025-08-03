<?php

/**
 * 考勤规则使用示例和数据库结构建议
 */

// 示例1：创建三次打卡规则
function createThreePunchRule() {
    $config = AttendanceConfig::getThreePunchConfig();
    
    // 自定义修改
    $config['group_name'] = '生产部门';
    $config['rules'][0]['start_time'] = '07:30';  // 早班提前半小时
    $config['rules'][0]['end_time'] = '08:30';
    $config['tolerance_minutes'] = 10;  // 容错时间改为10分钟
    
    // 保存到数据库
    return sysdata('pda_config_production', json_encode($config));
}

// 示例2：创建四次打卡规则
function createFourPunchRule() {
    $config = AttendanceConfig::getFourPunchConfig();
    
    // 自定义修改
    $config['group_name'] = '办公部门';
    $config['rules'][1]['start_time'] = '11:45';  // 中午下班时间调整
    $config['rules'][1]['end_time'] = '12:15';
    $config['rules'][2]['start_time'] = '13:45';  // 中午上班时间调整
    $config['rules'][2]['end_time'] = '14:15';
    
    return sysdata('pda_config_office', json_encode($config));
}

// 示例3：获取和验证配置
function getConfigExample() {
    $deviceSn = 'DEVICE001';
    $configKey = 'pda_config_' . $deviceSn;
    
    // 获取设备专用配置，如果没有则使用全局配置
    $config = json_decode(sysdata($configKey) ?: '', true);
    if (empty($config)) {
        $config = json_decode(sysdata('pda_config') ?: '', true);
    }
    
    // 如果还是没有，使用默认配置
    if (empty($config)) {
        $config = AttendanceConfig::getThreePunchConfig();
    }
    
    // 验证配置
    $validation = AttendanceConfig::validateConfig($config);
    if (!$validation['valid']) {
        throw new Exception('配置验证失败：' . $validation['message']);
    }
    
    return $config;
}

// 示例4：JSON数据格式示例

/**
 * 三次打卡模式的JSON格式示例：
 */
$threePunchExample = [
    "punch_mode" => 3,
    "group_name" => "标准班组（三次打卡）",
    "rules" => [
        [
            "type" => "morning",
            "name" => "早班",
            "start_time" => "08:00",
            "end_time" => "09:00",
            "required" => true
        ],
        [
            "type" => "afternoon",
            "name" => "中班",
            "start_time" => "13:00",
            "end_time" => "14:00",
            "required" => true
        ],
        [
            "type" => "overtime",
            "name" => "晚班",
            "start_time" => "18:00",
            "end_time" => "19:00",
            "required" => true
        ]
    ],
    "tolerance_minutes" => 15,
    "created_at" => "2024-01-01 00:00:00",
    "updated_at" => "2024-01-01 00:00:00"
];

/**
 * 四次打卡模式的JSON格式示例：
 */
$fourPunchExample = [
    "punch_mode" => 4,
    "group_name" => "标准班组（四次打卡）",
    "rules" => [
        [
            "type" => "morning_in",
            "name" => "早班上班",
            "start_time" => "08:00",
            "end_time" => "09:00",
            "required" => true
        ],
        [
            "type" => "noon_out",
            "name" => "中午下班",
            "start_time" => "12:00",
            "end_time" => "12:30",
            "required" => true
        ],
        [
            "type" => "noon_in",
            "name" => "中午上班",
            "start_time" => "13:30",
            "end_time" => "14:00",
            "required" => true
        ],
        [
            "type" => "evening_out",
            "name" => "晚班下班",
            "start_time" => "18:00",
            "end_time" => "19:00",
            "required" => true
        ]
    ],
    "tolerance_minutes" => 15,
    "created_at" => "2024-01-01 00:00:00",
    "updated_at" => "2024-01-01 00:00:00"
];

/**
 * 数据库表结构建议
 */

// 1. 考勤记录表（现有表修改建议）
$createWorkRecordsTableSQL = "
CREATE TABLE IF NOT EXISTS `company_user_work_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `work_date` date NOT NULL COMMENT '工作日期',
  `work_type` varchar(50) NOT NULL COMMENT '打卡类型（morning,afternoon,overtime,morning_in,noon_out,noon_in,evening_out）',
  `punch_time` datetime NOT NULL COMMENT '打卡时间',
  `device_sn` varchar(100) DEFAULT NULL COMMENT '设备序列号',
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'IP地址',
  `location` varchar(200) DEFAULT NULL COMMENT '打卡地点',
  `is_late` tinyint(1) DEFAULT 0 COMMENT '是否迟到',
  `is_early` tinyint(1) DEFAULT 0 COMMENT '是否早退',
  `minutes_diff` int(11) DEFAULT 0 COMMENT '与标准时间差异（分钟）',
  `punch_mode` tinyint(1) DEFAULT 3 COMMENT '打卡模式（3或4）',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_date_type` (`user_id`,`work_date`,`work_type`),
  KEY `idx_user_date` (`user_id`,`work_date`),
  KEY `idx_device` (`device_sn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户考勤记录表';
";

// 2. 考勤规则配置表（可选，如果不想存储在sysdata中）
$createAttendanceConfigTableSQL = "
CREATE TABLE IF NOT EXISTS `company_attendance_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `config_key` varchar(100) NOT NULL COMMENT '配置键名',
  `group_name` varchar(100) NOT NULL COMMENT '班组名称',
  `punch_mode` tinyint(1) NOT NULL COMMENT '打卡模式（3或4）',
  `config_data` json NOT NULL COMMENT '配置数据JSON',
  `is_active` tinyint(1) DEFAULT 1 COMMENT '是否启用',
  `device_sns` text COMMENT '适用设备序列号（逗号分隔）',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_config_key` (`config_key`),
  KEY `idx_punch_mode` (`punch_mode`),
  KEY `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='考勤规则配置表';
";

// 3. 用户班组关联表（可选）
$createUserGroupTableSQL = "
CREATE TABLE IF NOT EXISTS `company_user_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `group_name` varchar(100) NOT NULL COMMENT '班组名称',
  `config_key` varchar(100) NOT NULL COMMENT '关联的配置键名',
  `start_date` date NOT NULL COMMENT '生效开始日期',
  `end_date` date DEFAULT NULL COMMENT '生效结束日期',
  `is_active` tinyint(1) DEFAULT 1 COMMENT '是否启用',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_active` (`user_id`,`is_active`),
  KEY `idx_config_key` (`config_key`),
  KEY `idx_dates` (`start_date`,`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户班组关联表';
";

/**
 * 使用场景示例
 */

// 场景1：不同部门使用不同的打卡规则
function setupDepartmentRules() {
    // 生产部门 - 3次打卡
    $productionConfig = AttendanceConfig::getThreePunchConfig();
    $productionConfig['group_name'] = '生产部门';
    $productionConfig['rules'][0]['start_time'] = '07:00';  // 早班7点开始
    sysdata('pda_config_production', json_encode($productionConfig));
    
    // 办公部门 - 4次打卡
    $officeConfig = AttendanceConfig::getFourPunchConfig();
    $officeConfig['group_name'] = '办公部门';
    $officeConfig['rules'][0]['start_time'] = '09:00';  // 早班9点开始
    sysdata('pda_config_office', json_encode($officeConfig));
    
    // 保安部门 - 自定义3次打卡
    $securityConfig = AttendanceConfig::getThreePunchConfig();
    $securityConfig['group_name'] = '保安部门';
    $securityConfig['rules'][0]['start_time'] = '06:00';  // 早班6点
    $securityConfig['rules'][1]['start_time'] = '14:00';  // 中班2点
    $securityConfig['rules'][2]['start_time'] = '22:00';  // 晚班10点
    sysdata('pda_config_security', json_encode($securityConfig));
}

// 场景2：特殊设备使用特殊规则
function setupDeviceSpecificRules() {
    $deviceSn = 'GATE001';  // 大门设备
    $config = AttendanceConfig::getFourPunchConfig();
    $config['group_name'] = '大门考勤点';
    $config['tolerance_minutes'] = 5;  // 大门设备要求更严格
    
    sysdata('pda_config_' . $deviceSn, json_encode($config));
}

// 场景3：临时调整打卡时间
function adjustTemporarySchedule($configKey, $adjustments) {
    $config = json_decode(sysdata($configKey) ?: '', true);
    if (!$config) {
        throw new Exception('配置不存在');
    }
    
    // 应用调整
    foreach ($adjustments as $ruleIndex => $adjustment) {
        if (isset($config['rules'][$ruleIndex])) {
            if (isset($adjustment['start_time'])) {
                $config['rules'][$ruleIndex]['start_time'] = $adjustment['start_time'];
            }
            if (isset($adjustment['end_time'])) {
                $config['rules'][$ruleIndex]['end_time'] = $adjustment['end_time'];
            }
        }
    }
    
    $config['updated_at'] = date('Y-m-d H:i:s');
    return sysdata($configKey, json_encode($config));
}

/**
 * API接口示例
 */

// 获取用户适用的打卡规则
function getUserAttendanceRule($userId, $deviceSn = null) {
    // 1. 先检查用户是否有特定班组
    $userGroup = Db::name('company_user_groups')
        ->where('user_id', $userId)
        ->where('is_active', 1)
        ->where('start_date', '<=', date('Y-m-d'))
        ->where(function($query) {
            $query->whereNull('end_date')->whereOr('end_date', '>=', date('Y-m-d'));
        })
        ->find();
    
    if ($userGroup) {
        $configKey = $userGroup['config_key'];
    } else if ($deviceSn) {
        // 2. 检查设备专用配置
        $configKey = 'pda_config_' . $deviceSn;
    } else {
        // 3. 使用全局配置
        $configKey = 'pda_config';
    }
    
    $config = json_decode(sysdata($configKey) ?: '', true);
    if (empty($config)) {
        $config = AttendanceConfig::getThreePunchConfig();
    }
    
    return $config;
}

// 批量导入班组配置
function importGroupConfigs($configsData) {
    $results = [];
    
    foreach ($configsData as $groupData) {
        $validation = AttendanceConfig::validateConfig($groupData);
        if (!$validation['valid']) {
            $results[] = [
                'group_name' => $groupData['group_name'] ?? 'Unknown',
                'status' => 'error',
                'message' => $validation['message']
            ];
            continue;
        }
        
        $configKey = 'pda_config_' . strtolower(str_replace(' ', '_', $groupData['group_name']));
        $groupData['created_at'] = date('Y-m-d H:i:s');
        $groupData['updated_at'] = date('Y-m-d H:i:s');
        
        if (sysdata($configKey, json_encode($groupData))) {
            $results[] = [
                'group_name' => $groupData['group_name'],
                'status' => 'success',
                'config_key' => $configKey
            ];
        } else {
            $results[] = [
                'group_name' => $groupData['group_name'],
                'status' => 'error',
                'message' => '保存失败'
            ];
        }
    }
    
    return $results;
}

?>