<?php
require_once 'includes/date_utils.php';

function assertDateEquals($expected, $actual, $message)
{
    $expectedStr = is_string($expected) ? $expected : $expected->format('Y-m-d');
    $actualStr = is_string($actual) ? $actual : $actual->format('Y-m-d');
    
    $passed = ($expectedStr === $actualStr);
    $statusClass = $passed ? 'pass' : 'fail';
    $statusText = $passed ? 'PASS' : 'FAIL';
    
    echo "<tr class=\"$statusClass\">\n";
    echo "  <td>$message</td>\n";
    echo "  <td>$expectedStr</td>\n";
    echo "  <td>$actualStr</td>\n";
    echo "  <td class=\"status\">$statusText</td>\n";
    echo "</tr>\n";
    
    return $passed;
}

$passed = 0;
$total = 0;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Date Utils Test Suite</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        h2 { color: #555; margin-top: 30px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .pass { background-color: #e8f5e8; }
        .fail { background-color: #ffe8e8; }
        .status { font-weight: bold; }
        .pass .status { color: #2e7d32; }
        .fail .status { color: #c62828; }
        .summary { margin-top: 30px; padding: 20px; background: #f9f9f9; border-radius: 8px; font-size: 1.1em; }
        .summary.passed { background: #e8f5e8; color: #2e7d32; }
        .summary.failed { background: #ffe8e8; color: #c62828; }
        .test-group { margin-bottom: 30px; }
    </style>
</head>
<body>
<div class="container">
    <h1>Date Utils Test Suite</h1>
    
    <div class="test-group">
        <h2>Test Group 1: End of Month - Monthly</h2>
        <table>
            <tr>
                <th>Test Description</th>
                <th>Expected</th>
                <th>Actual</th>
                <th>Status</th>
            </tr>
            <?php
            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-01-31');
            $next = calculateNextPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-02-29', $next, 'Jan 31 + 1 month (leap year Feb)')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2025-01-31');
            $next = calculateNextPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2025-02-28', $next, 'Jan 31 + 1 month (non-leap year Feb)')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-03-31');
            $next = calculateNextPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-04-30', $next, 'Mar 31 + 1 month (Apr has 30 days)')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-05-31');
            $next = calculateNextPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-06-30', $next, 'May 31 + 1 month (Jun has 30 days)')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-08-31');
            $next = calculateNextPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-09-30', $next, 'Aug 31 + 1 month (Sep has 30 days)')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-10-31');
            $next = calculateNextPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-11-30', $next, 'Oct 31 + 1 month (Nov has 30 days)')) {
                $passed++;
            }
            ?>
        </table>
    </div>

    <div class="test-group">
        <h2>Test Group 2: Leap Year - February 29</h2>
        <table>
            <tr>
                <th>Test Description</th>
                <th>Expected</th>
                <th>Actual</th>
                <th>Status</th>
            </tr>
            <?php
            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-02-29');
            $next = calculateNextPaymentDate($date, 'Yearly', 1);
            if (assertDateEquals('2025-02-28', $next, 'Feb 29, 2024 + 1 year (non-leap year)')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-02-29');
            $next = calculateNextPaymentDate($date, 'Yearly', 4);
            if (assertDateEquals('2028-02-29', $next, 'Feb 29, 2024 + 4 years (leap year)')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2020-02-29');
            $next = calculateNextPaymentDate($date, 'Yearly', 1);
            if (assertDateEquals('2021-02-28', $next, 'Feb 29, 2020 + 1 year (non-leap year)')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-02-29');
            $next = calculateNextPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-03-31', $next, 'Feb 29 + 1 month (Mar has 31 days, original was end of month)')) {
                $passed++;
            }
            ?>
        </table>
    </div>

    <div class="test-group">
        <h2>Test Group 3: Custom Cycles</h2>
        <table>
            <tr>
                <th>Test Description</th>
                <th>Expected</th>
                <th>Actual</th>
                <th>Status</th>
            </tr>
            <?php
            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-01-31');
            $next = calculateNextPaymentDate($date, 'Monthly', 2);
            if (assertDateEquals('2024-03-31', $next, 'Jan 31 + 2 months')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-01-31');
            $next = calculateNextPaymentDate($date, 'Monthly', 3);
            if (assertDateEquals('2024-04-30', $next, 'Jan 31 + 3 months (Apr has 30 days)')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-03-15');
            $next = calculateNextPaymentDate($date, 'Monthly', 6);
            if (assertDateEquals('2024-09-15', $next, 'Mar 15 + 6 months')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-05-31');
            $next = calculateNextPaymentDate($date, 'Monthly', 3);
            if (assertDateEquals('2024-08-31', $next, 'May 31 + 3 months')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-10-31');
            $next = calculateNextPaymentDate($date, 'Monthly', 4);
            if (assertDateEquals('2025-02-28', $next, 'Oct 31 + 4 months (Feb non-leap)')) {
                $passed++;
            }
            ?>
        </table>
    </div>

    <div class="test-group">
        <h2>Test Group 4: Daily and Weekly</h2>
        <table>
            <tr>
                <th>Test Description</th>
                <th>Expected</th>
                <th>Actual</th>
                <th>Status</th>
            </tr>
            <?php
            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-01-15');
            $next = calculateNextPaymentDate($date, 'Daily', 1);
            if (assertDateEquals('2024-01-16', $next, 'Daily + 1 day')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-01-15');
            $next = calculateNextPaymentDate($date, 'Daily', 7);
            if (assertDateEquals('2024-01-22', $next, 'Daily + 7 days')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-01-15');
            $next = calculateNextPaymentDate($date, 'Weekly', 1);
            if (assertDateEquals('2024-01-22', $next, 'Weekly + 1 week')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-01-15');
            $next = calculateNextPaymentDate($date, 'Weekly', 2);
            if (assertDateEquals('2024-01-29', $next, 'Weekly + 2 weeks')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-02-28');
            $next = calculateNextPaymentDate($date, 'Daily', 2);
            if (assertDateEquals('2024-03-01', $next, 'Feb 28 + 2 days (leap year Feb 29 exists)')) {
                $passed++;
            }
            ?>
        </table>
    </div>

    <div class="test-group">
        <h2>Test Group 5: Backward Calculation</h2>
        <table>
            <tr>
                <th>Test Description</th>
                <th>Expected</th>
                <th>Actual</th>
                <th>Status</th>
            </tr>
            <?php
            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-02-29');
            $prev = calculatePreviousPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-01-31', $prev, 'Feb 29 - 1 month (end of month preserved)')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-04-30');
            $prev = calculatePreviousPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-03-31', $prev, 'Apr 30 - 1 month')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2025-02-28');
            $prev = calculatePreviousPaymentDate($date, 'Yearly', 1);
            if (assertDateEquals('2024-02-29', $prev, 'Feb 28, 2025 - 1 year (to leap year Feb 29)')) {
                $passed++;
            }
            ?>
        </table>
    </div>

    <div class="test-group">
        <h2>Test Group 6: Payment Dates in Range (Monthly Stats)</h2>
        <table>
            <tr>
                <th>Test Description</th>
                <th>Expected</th>
                <th>Actual</th>
                <th>Status</th>
            </tr>
            <?php
            $total++;
            $reference = DateTime::createFromFormat('Y-m-d', '2024-01-31');
            $dates = getPaymentDatesInMonth(2024, 2, CYCLE_MONTHLY, 1, $reference);
            $actual = count($dates) === 1 ? $dates[0]->format('Y-m-d') : 'none';
            if (assertDateEquals('2024-02-29', $actual, 'Jan 31 monthly, check Feb 2024 payments')) {
                $passed++;
            }

            $total++;
            $reference = DateTime::createFromFormat('Y-m-d', '2024-01-31');
            $dates = getPaymentDatesInMonth(2025, 2, CYCLE_MONTHLY, 1, $reference);
            $actual = count($dates) === 1 ? $dates[0]->format('Y-m-d') : 'none';
            if (assertDateEquals('2025-02-28', $actual, 'Jan 31 monthly, check Feb 2025 payments (non-leap)')) {
                $passed++;
            }

            $total++;
            $reference = DateTime::createFromFormat('Y-m-d', '2024-01-15');
            $dates = getPaymentDatesInMonth(2024, 3, CYCLE_MONTHLY, 1, $reference);
            $actual = count($dates) === 1 ? $dates[0]->format('Y-m-d') : 'none';
            if (assertDateEquals('2024-03-15', $actual, '15th monthly, check Mar 2024 payments')) {
                $passed++;
            }

            $total++;
            $reference = DateTime::createFromFormat('Y-m-d', '2024-01-01');
            $dates = getPaymentDatesInMonth(2024, 1, CYCLE_DAILY, 15, $reference);
            $expected = ['2024-01-01', '2024-01-16', '2024-01-31'];
            $actual = array_map(function($d) { return $d->format('Y-m-d'); }, $dates);
            $success = (count($dates) === 3 && $expected === $actual);
            $actualStr = implode(', ', $actual);
            $expectedStr = implode(', ', $expected);
            echo "<tr class=\"" . ($success ? 'pass' : 'fail') . "\">\n";
            echo "  <td>Every 15 days starting Jan 1, check Jan 2024 payments</td>\n";
            echo "  <td>$expectedStr</td>\n";
            echo "  <td>$actualStr</td>\n";
            echo "  <td class=\"status\">" . ($success ? 'PASS' : 'FAIL') . "</td>\n";
            echo "</tr>\n";
            if ($success) {
                $passed++;
            }
            ?>
        </table>
    </div>

    <div class="test-group">
        <h2>Test Group 7: Non-end-of-month dates</h2>
        <table>
            <tr>
                <th>Test Description</th>
                <th>Expected</th>
                <th>Actual</th>
                <th>Status</th>
            </tr>
            <?php
            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-01-15');
            $next = calculateNextPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-02-15', $next, 'Jan 15 + 1 month')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-03-15');
            $next = calculateNextPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-04-15', $next, 'Mar 15 + 1 month')) {
                $passed++;
            }

            $total++;
            $date = DateTime::createFromFormat('Y-m-d', '2024-02-15');
            $next = calculateNextPaymentDate($date, 'Monthly', 1);
            if (assertDateEquals('2024-03-15', $next, 'Feb 15 + 1 month')) {
                $passed++;
            }
            ?>
        </table>
    </div>

    <div class="summary <?= $passed === $total ? 'passed' : 'failed' ?>">
        <strong>Summary:</strong> <?= $passed ?> / <?= $total ?> tests passed
        <?php if ($passed === $total): ?>
            <span style="margin-left: 20px;">✅ All tests passed!</span>
        <?php else: ?>
            <span style="margin-left: 20px;">❌ <?= $total - $passed ?> test(s) failed</span>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
