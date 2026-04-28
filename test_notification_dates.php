<?php
/**
 * 测试通知日期计算逻辑
 * 模拟 sendnotifications.php 中的日期计算，验证各种场景
 */

echo "=== 测试通知日期计算逻辑 ===\n\n";

// 模拟当前日期
$testScenarios = [
    // 场景 1: 今天到期，提前 0 天提醒
    [
        'currentDate' => '2026-04-28 10:00:00',
        'nextPayment' => '2026-04-28',
        'daysToCompare' => 0,
        'expected' => true,
        'description' => '今天到期，提前 0 天提醒'
    ],
    // 场景 2: 明天到期，提前 1 天提醒（当前时间上午 10 点，下次支付时间默认为 00:00:00）
    [
        'currentDate' => '2026-04-28 10:00:00',
        'nextPayment' => '2026-04-29',
        'daysToCompare' => 1,
        'expected' => true,
        'description' => '明天到期，提前 1 天提醒（当前时间 10:00，下次支付 00:00）'
    ],
    // 场景 3: 明天到期，提前 1 天提醒（当前时间凌晨 1 点，下次支付时间默认为 00:00:00）
    [
        'currentDate' => '2026-04-28 01:00:00',
        'nextPayment' => '2026-04-29',
        'daysToCompare' => 1,
        'expected' => true,
        'description' => '明天到期，提前 1 天提醒（当前时间 01:00，下次支付 00:00）'
    ],
    // 场景 4: 后天到期，提前 2 天提醒
    [
        'currentDate' => '2026-04-28 10:00:00',
        'nextPayment' => '2026-04-30',
        'daysToCompare' => 2,
        'expected' => true,
        'description' => '后天到期，提前 2 天提醒'
    ],
    // 场景 5: 昨天到期（过期），不应该提醒
    [
        'currentDate' => '2026-04-28 10:00:00',
        'nextPayment' => '2026-04-27',
        'daysToCompare' => 0,
        'expected' => false,
        'description' => '昨天到期（过期），不应该提醒'
    ],
    // 场景 6: 3 天后到期，提前 1 天提醒（不应该提醒）
    [
        'currentDate' => '2026-04-28 10:00:00',
        'nextPayment' => '2026-05-01',
        'daysToCompare' => 1,
        'expected' => false,
        'description' => '3 天后到期，提前 1 天提醒（不应该提醒）'
    ],
    // 场景 7: 相同日期，不同时间（当前时间 23:00，下次支付 00:00 算同一天）
    [
        'currentDate' => '2026-04-28 23:00:00',
        'nextPayment' => '2026-04-28',
        'daysToCompare' => 0,
        'expected' => true,
        'description' => '今天 23:00，今天到期，提前 0 天提醒'
    ],
    // 场景 8: 明天到期，但提前 3 天提醒（不应该提醒）
    [
        'currentDate' => '2026-04-28 10:00:00',
        'nextPayment' => '2026-04-29',
        'daysToCompare' => 3,
        'expected' => false,
        'description' => '明天到期，提前 3 天提醒（不应该提醒）'
    ],
];

echo "=== 测试原始逻辑 (sendnotifications.php 中的逻辑) ===\n\n";

foreach ($testScenarios as $index => $scenario) {
    $currentDate = new DateTime($scenario['currentDate']);
    $nextPaymentDate = new DateTime($scenario['nextPayment']);
    $daysToCompare = $scenario['daysToCompare'];
    
    // 模拟原始逻辑
    $difference = $currentDate->diff($nextPaymentDate)->days;
    if ($nextPaymentDate > $currentDate) {
        $difference += 1;
    }
    
    $shouldNotify = ($difference === $daysToCompare && $nextPaymentDate->format('Y-m-d') >= $currentDate->format('Y-m-d'));
    
    $status = $shouldNotify === $scenario['expected'] ? '✓ PASS' : '✗ FAIL';
    $expectedStr = $scenario['expected'] ? '应该提醒' : '不应该提醒';
    $actualStr = $shouldNotify ? '实际提醒' : '实际不提醒';
    
    echo "场景 " . ($index + 1) . ": {$scenario['description']}\n";
    echo "  当前日期: {$currentDate->format('Y-m-d H:i:s')}\n";
    echo "  下次支付: {$nextPaymentDate->format('Y-m-d H:i:s')}\n";
    echo "  提前提醒天数: $daysToCompare\n";
    echo "  原始计算 difference: $difference\n";
    echo "  期望: $expectedStr, 实际: $actualStr\n";
    echo "  结果: $status\n\n";
}

echo "\n=== 分析问题 ===\n\n";

echo "问题 1: DateTime::diff() 的 days 属性返回的是完整的 24 小时天数，不是日历天数\n";
echo "例如: 2026-04-28 10:00:00 到 2026-04-29 00:00:00，diff()->days = 0（不到 24 小时）\n\n";

echo "问题 2: 原始逻辑中的 '+1' 处理不完整\n";
echo "当 nextPaymentDate > currentDate 时加 1，但这会导致：\n";
echo "- 当 diff()->days = 0 且 nextPaymentDate > currentDate 时：difference = 1（正确）\n";
echo "- 当 diff()->days = 1 且 nextPaymentDate > currentDate 时：difference = 2（错误！应该是 1）\n\n";

echo "=== 建议的修复方案 ===\n\n";

echo "方案：使用日期格式（忽略时间）来计算天数差\n\n";

echo "测试修复后的逻辑：\n\n";

foreach ($testScenarios as $index => $scenario) {
    $currentDate = new DateTime($scenario['currentDate']);
    $nextPaymentDate = new DateTime($scenario['nextPayment']);
    $daysToCompare = $scenario['daysToCompare'];
    
    // 修复后的逻辑：只比较日期部分
    $currentDateOnly = DateTime::createFromFormat('Y-m-d', $currentDate->format('Y-m-d'));
    $nextPaymentDateOnly = DateTime::createFromFormat('Y-m-d', $nextPaymentDate->format('Y-m-d'));
    
    $interval = $currentDateOnly->diff($nextPaymentDateOnly);
    $difference = $interval->days;
    
    // 如果是过去的日期，invert 为 1
    if ($interval->invert === 1) {
        $difference = -$difference;
    }
    
    $shouldNotify = ($difference === $daysToCompare && $difference >= 0);
    
    $status = $shouldNotify === $scenario['expected'] ? '✓ PASS' : '✗ FAIL';
    $expectedStr = $scenario['expected'] ? '应该提醒' : '不应该提醒';
    $actualStr = $shouldNotify ? '实际提醒' : '实际不提醒';
    
    echo "场景 " . ($index + 1) . ": {$scenario['description']}\n";
    echo "  当前日期: {$currentDate->format('Y-m-d H:i:s')}\n";
    echo "  下次支付: {$nextPaymentDate->format('Y-m-d H:i:s')}\n";
    echo "  提前提醒天数: $daysToCompare\n";
    echo "  修复后计算 difference: $difference\n";
    echo "  期望: $expectedStr, 实际: $actualStr\n";
    echo "  结果: $status\n\n";
}

echo "=== 其他问题分析 ===\n\n";

echo "问题 3: 没有去重机制\n";
echo "代码中没有记录哪些订阅已经发送过通知。如果 cron 一天内多次运行，同一个订阅会被重复提醒。\n\n";

echo "问题 4: 同一天多个订阅的索引问题\n";
echo "代码中 \$i 是全局递增的，但 \$notify 是按 payer_user_id 分组的。\n";
echo "例如：\n";
echo "  订阅 1 (payer_user_id = 1): \$notify[1][0]\n";
echo "  订阅 2 (payer_user_id = 1): \$notify[1][1]\n";
echo "  订阅 3 (payer_user_id = 2): \$notify[2][2]  ← 索引从 2 开始，不是 0！\n\n";
echo "虽然 foreach 能正确遍历所有元素，但这是代码风格问题。\n\n";

echo "问题 5: 已停用订阅的处理\n";
echo "查询条件: inactive = 0，这是正确的。已停用的订阅不会被通知。\n\n";

echo "问题 6: 已过期订阅的处理\n";
echo "原始条件: \$nextPaymentDate->format('Y-m-d') >= \$currentDate->format('Y-m-d')\n";
echo "这个条件确保了只有今天或未来的订阅才会被考虑。\n";
echo "但日期计算逻辑有问题，可能导致：\n";
echo "  - 快到期的订阅没被提醒\n";
echo "  - 或者某些情况下过期的订阅被错误地通知\n";
?>