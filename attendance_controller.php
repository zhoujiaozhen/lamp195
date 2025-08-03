<?php

require_once 'attendance_config.php';

/**
 * 考勤控制器
 * 支持多种打卡模式的配置和验证
 */
class AttendanceController
{
    private $request;
    private $apiUrl;
    
    public function __construct()
    {
        // 假设这里有初始化逻辑
    }
    
    /**
     * 验证用户打卡记录（支持新的规则格式）
     * @param array $userInfo 用户信息
     * @param array $device 设备信息
     * @return void
     * @throws Exception
     */
    private function checkUserWorkRecords($userInfo, $device)
    {   
        // 处理时间参数
        $recogDate = date('Y-m-d');
        $recogHiTime = date('H:i');
        
        // 获取设备或全局的考勤配置
        $pda_work_config = 'pda_config_'.$device['device_sn'];
        $pdaWordConfig = json_decode(sysdata($pda_work_config) ?: '',true);
        $timeConfig = empty($pdaWordConfig) ? json_decode(sysdata('pda_config') ?: '',true) : $pdaWordConfig;
        
        // 如果没有配置，使用默认的3次打卡模式
        if (empty($timeConfig)) {
            $timeConfig = AttendanceConfig::getThreePunchConfig();
        }
        
        // 验证配置格式
        $validation = AttendanceConfig::validateConfig($timeConfig);
        if (!$validation['valid']) {
            throw new \Exception('考勤配置格式错误：' . $validation['message']);
        }
        
        // 根据当前时间判断应该打哪个卡
        $currentPunchType = null;
        $currentPunchName = '';
        
        foreach ($timeConfig['rules'] as $rule) {
            // 检查是否在打卡时间范围内
            if ($recogHiTime >= $rule['start_time'] && $recogHiTime < $rule['end_time']) {
                $currentPunchType = $rule['type'];
                $currentPunchName = $rule['name'];
                break;
            }
        }
        
        // 未在任何打卡时间内
        if ($currentPunchType === null) {
            throw new \Exception('当前时间不在任何考勤时间段内！');
        }
        
        // 检查是否已存在相同work_type的考勤记录
        $existingRecord = Db::name('company_user_work_records')
            ->where('user_id', $userInfo['id'])
            ->where('work_date', $recogDate)
            ->where('work_type', $currentPunchType)
            ->find();
            
        if ($existingRecord) {
            throw new \Exception("{$userInfo['nickname']}{$currentPunchName}已打卡！");
        }
        
        // 这里可以添加额外的验证逻辑，比如检查是否按顺序打卡等
        $this->validatePunchSequence($userInfo['id'], $recogDate, $currentPunchType, $timeConfig);
    }
    
    /**
     * 验证打卡顺序（可选的业务逻辑）
     */
    private function validatePunchSequence($userId, $workDate, $currentPunchType, $timeConfig)
    {
        // 获取今天已有的打卡记录
        $existingRecords = Db::name('company_user_work_records')
            ->where('user_id', $userId)
            ->where('work_date', $workDate)
            ->column('work_type');
        
        // 根据打卡模式进行顺序验证
        if ($timeConfig['punch_mode'] == 4) {
            // 4次打卡模式的顺序验证
            $sequence = ['morning_in', 'noon_out', 'noon_in', 'evening_out'];
            $currentIndex = array_search($currentPunchType, $sequence);
            
            if ($currentIndex === false) {
                throw new \Exception('无效的打卡类型');
            }
            
            // 检查前面的打卡是否完成
            for ($i = 0; $i < $currentIndex; $i++) {
                if (!in_array($sequence[$i], $existingRecords)) {
                    $ruleName = '';
                    foreach ($timeConfig['rules'] as $rule) {
                        if ($rule['type'] === $sequence[$i]) {
                            $ruleName = $rule['name'];
                            break;
                        }
                    }
                    throw new \Exception("请先完成{$ruleName}打卡");
                }
            }
        }
        // 3次打卡模式可以不强制顺序，或者添加其他验证逻辑
    }
    
    /**
     * 批量设置考勤（修改后支持不同打卡模式）
     * @auth true
     */
    public function config()
    {
        if($this->request->isGet()){
            // 获取当前配置，如果没有则返回默认的3次打卡配置
            $currentConfig = json_decode(sysdata('pda_config') ?: '',true);
            if (empty($currentConfig)) {
                $currentConfig = AttendanceConfig::getThreePunchConfig();
            }
            $this->data = $currentConfig;
            $this->fetch();
        } else {
            $data = $this->request->post();
            
            // 验证提交的配置数据
            $validation = AttendanceConfig::validateConfig($data);
            if (!$validation['valid']) {
                $this->error('配置验证失败：' . $validation['message']);
                return;
            }
            
            // 添加更新时间
            $data['updated_at'] = date('Y-m-d H:i:s');
            if (!isset($data['created_at'])) {
                $data['created_at'] = date('Y-m-d H:i:s');
            }
            
            // 保存配置到数据库
            if (sysdata('pda_config', json_encode($data))) {
                
                // 获取所有门禁设备
                $deviceSnList = Db::name('company_device_pda')
                    ->where(['deleted' => 0, 'device_type' => 1])
                    ->column('device_sn');
                    
                if(empty($deviceSnList)) {
                    $this->error('下发失败，无门禁设备！');
                    return;
                }
                
                $device_sns = "'" . implode("','", $deviceSnList) . "'";
                
                // 构建设备规则数据
                $validCycles = [];
                foreach ($data['rules'] as $rule) {
                    $validCycles[] = [
                        "start_time" => $rule['start_time'],
                        "end_time" => $rule['end_time'],
                    ];
                }
                
                $sendData = [
                    "cmd" => "addPassRule",
                    "device_sns" => $device_sns,
                    "rule" => [
                        [
                            "id" => "1",
                            "rule_name" => $data['group_name'] . "_V" . time(),
                            "version" => time(),
                            "punch_mode" => $data['punch_mode'], // 添加打卡模式到设备规则
                            "weekday" => [
                                [
                                    "day" => [1,2,3,4,5,6,7],
                                    "valid_cycle" => $validCycles
                                ]
                            ]
                        ]
                    ]
                ];
                
                // 发送到设备
                $result = http_post($this->apiUrl, $sendData);
                $resultData = json_decode($result, true);
                
                if($resultData['code'] == 1){
                    $this->success('考勤规则配置成功！', '');
                } else {
                    $this->error($resultData['info']);
                }
            } else {
                $this->error('数据保存失败，请稍候再试!');
            }
        }
    }
    
    /**
     * 获取预设的打卡模式配置
     */
    public function getPresetConfigs()
    {
        $presets = [
            'three_punch' => AttendanceConfig::getThreePunchConfig(),
            'four_punch' => AttendanceConfig::getFourPunchConfig()
        ];
        
        $this->success('获取成功', '', $presets);
    }
    
    /**
     * 复制配置到特定设备
     */
    public function copyConfigToDevice()
    {
        $deviceSn = $this->request->post('device_sn');
        $config = $this->request->post('config');
        
        if (empty($deviceSn) || empty($config)) {
            $this->error('参数不完整');
            return;
        }
        
        // 验证配置
        $validation = AttendanceConfig::validateConfig($config);
        if (!$validation['valid']) {
            $this->error('配置验证失败：' . $validation['message']);
            return;
        }
        
        // 保存设备专用配置
        $deviceConfigKey = 'pda_config_' . $deviceSn;
        $config['updated_at'] = date('Y-m-d H:i:s');
        
        if (sysdata($deviceConfigKey, json_encode($config))) {
            $this->success('设备配置保存成功');
        } else {
            $this->error('设备配置保存失败');
        }
    }
}