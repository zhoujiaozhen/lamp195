<?php

/**
 * 打卡规则配置类
 * 支持3次打卡（早中晚）和4次打卡（早晚+中午两次）模式
 */
class AttendanceConfig
{
    /**
     * 获取打卡规则配置的JSON格式说明
     * 
     * JSON数据格式设计：
     * {
     *   "punch_mode": 3,  // 打卡模式：3=三次打卡，4=四次打卡
     *   "group_name": "标准班组",  // 班组名称
     *   "rules": [
     *     {
     *       "type": "morning",           // 打卡类型
     *       "name": "早班",              // 显示名称
     *       "start_time": "08:00",       // 开始时间
     *       "end_time": "09:00",         // 结束时间
     *       "required": true             // 是否必须打卡
     *     }
     *   ],
     *   "tolerance_minutes": 15,  // 容错时间（分钟）
     *   "created_at": "2024-01-01 00:00:00",
     *   "updated_at": "2024-01-01 00:00:00"
     * }
     */
    
    /**
     * 获取3次打卡模式的默认配置
     */
    public static function getThreePunchConfig()
    {
        return [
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
            "created_at" => date('Y-m-d H:i:s'),
            "updated_at" => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * 获取4次打卡模式的默认配置
     */
    public static function getFourPunchConfig()
    {
        return [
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
            "created_at" => date('Y-m-d H:i:s'),
            "updated_at" => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * 验证配置数据格式
     */
    public static function validateConfig($config)
    {
        if (!is_array($config)) {
            return ['valid' => false, 'message' => '配置数据格式错误'];
        }
        
        // 检查必需字段
        $requiredFields = ['punch_mode', 'group_name', 'rules'];
        foreach ($requiredFields as $field) {
            if (!isset($config[$field])) {
                return ['valid' => false, 'message' => "缺少必需字段: {$field}"];
            }
        }
        
        // 检查打卡模式
        if (!in_array($config['punch_mode'], [3, 4])) {
            return ['valid' => false, 'message' => '打卡模式只能是3或4'];
        }
        
        // 检查规则数量
        $expectedRulesCount = $config['punch_mode'];
        if (count($config['rules']) !== $expectedRulesCount) {
            return ['valid' => false, 'message' => "规则数量不匹配，期望{$expectedRulesCount}个，实际" . count($config['rules']) . "个"];
        }
        
        // 检查每个规则的格式
        foreach ($config['rules'] as $index => $rule) {
            $ruleRequiredFields = ['type', 'name', 'start_time', 'end_time', 'required'];
            foreach ($ruleRequiredFields as $field) {
                if (!isset($rule[$field])) {
                    return ['valid' => false, 'message' => "规则{$index}缺少字段: {$field}"];
                }
            }
            
            // 验证时间格式
            if (!preg_match('/^\d{2}:\d{2}$/', $rule['start_time']) || 
                !preg_match('/^\d{2}:\d{2}$/', $rule['end_time'])) {
                return ['valid' => false, 'message' => "规则{$index}时间格式错误，应为HH:MM"];
            }
            
            // 验证时间逻辑
            if (strtotime($rule['start_time']) >= strtotime($rule['end_time'])) {
                return ['valid' => false, 'message' => "规则{$index}开始时间不能大于等于结束时间"];
            }
        }
        
        return ['valid' => true, 'message' => '配置验证通过'];
    }
}