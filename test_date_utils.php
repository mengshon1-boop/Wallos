<?php

require_once __DIR__ . '/includes/date_utils.php';

function assertDateEquals($expected, $actual, $message)
{
    $expectedStr = is_string($expected) ? $expected : $expected->format('Y-m-d');
    $actualStr = is_string($actual) ? $actual : $actual->format('Y-m-d');
    
    if ($expectedStr === $actualStr) {
        echo "[PASS] $message\n";
        echo "       Expected: $expectedStr, Got: $actualStr\n\n";
        return true;
    } else {
        echo "[FAIL] $message\n";
        echo "       Expected: $expectedStr, Got: $actualStr\n\n";
        return false;
    }
}

function runTests()
{
    $passed = 0;
    $total = 0;
    
    echo "======================================\n";
    echo "  Date Utils Test Suite\n";
    echo "======================================\n\n";
    
    echo "--------------------------------------\n";
    echo "Test Group 1: End of Month - Monthly\n";
    echo "--------------------------------------\n\n";
    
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
    
    echo "\n--------------------------------------\n";
    echo "Test Group 1b: Jan 30 Monthly (NOT end of month)\n";
    echo "--------------------------------------\n\n";
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2024-01-30');
    $next = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-02-29', $next, 'Jan 30 + 1 month (leap year Feb, Feb has no 30)')) {
        $passed++;
    }
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2025-01-30');
    $next = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2025-02-28', $next, 'Jan 30 + 1 month (non-leap year Feb, Feb has no 30)')) {
        $passed++;
    }
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2024-01-30');
    $next = calculateNextPaymentDate($date, 'Monthly', 2);
    if (assertDateEquals('2024-03-30', $next, 'Jan 30 + 2 months (Mar has 31, so 30 is valid)')) {
        $passed++;
    }
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2024-04-30');
    $next = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-05-30', $next, 'Apr 30 + 1 month (May has 31, so 30 is valid)')) {
        $passed++;
    }
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2024-03-30');
    $next = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-04-30', $next, 'Mar 30 + 1 month (Apr has 30, exact match)')) {
        $passed++;
    }
    
    echo "\n--------------------------------------\n";
    echo "Test Group 1c: Consecutive Renewals - Critical!\n";
    echo "--------------------------------------\n\n";
    
    echo "=== Test: Jan 30 monthly, consecutive renewals ===\n";
    $date = DateTime::createFromFormat('Y-m-d', '2024-01-30');
    echo "Start: " . $date->format('Y-m-d') . "\n";
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-02-29', $date, '  Step 1: Jan 30 -> Feb 29 (Feb has no 30)')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-03-30', $date, '  Step 2: Feb 29 -> Mar 30 (BACK TO 30, not 31!)')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-04-30', $date, '  Step 3: Mar 30 -> Apr 30')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-05-30', $date, '  Step 4: Apr 30 -> May 30')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-06-30', $date, '  Step 5: May 30 -> Jun 30')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-07-30', $date, '  Step 6: Jun 30 -> Jul 30')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-08-30', $date, '  Step 7: Jul 30 -> Aug 30')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-09-30', $date, '  Step 8: Aug 30 -> Sep 30')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-10-30', $date, '  Step 9: Sep 30 -> Oct 30')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-11-30', $date, '  Step 10: Oct 30 -> Nov 30')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-12-30', $date, '  Step 11: Nov 30 -> Dec 30')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2025-01-30', $date, '  Step 12: Dec 30 -> Jan 30 (one year later)')) {
        $passed++;
    }
    
    echo "\n=== Test: Jan 31 monthly, consecutive renewals ===\n";
    $date = DateTime::createFromFormat('Y-m-d', '2024-01-31');
    echo "Start: " . $date->format('Y-m-d') . "\n";
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-02-29', $date, '  Step 1: Jan 31 -> Feb 29 (Feb last day)')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-03-30', $date, '  Step 2: Feb 29 -> Mar 30 (using anchor 30)')) {
        $passed++;
    }
    
    echo "\n=== Test: Apr 30 monthly (30-day month), consecutive renewals ===\n";
    $date = DateTime::createFromFormat('Y-m-d', '2024-04-30');
    echo "Start: " . $date->format('Y-m-d') . "\n";
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-05-30', $date, '  Step 1: Apr 30 -> May 30')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-06-30', $date, '  Step 2: May 30 -> Jun 30')) {
        $passed++;
    }
    
    echo "\n--------------------------------------\n";
    echo "Test Group 2: Leap Year - February 29\n";
    echo "--------------------------------------\n\n";
    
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
    if (assertDateEquals('2024-03-30', $next, 'Feb 29 + 1 month (using anchor 30)')) {
        $passed++;
    }
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2024-02-29');
    $next = calculateNextPaymentDate($date, 'Monthly', 12);
    if (assertDateEquals('2025-02-28', $next, 'Feb 29 + 12 months (same as yearly, non-leap)')) {
        $passed++;
    }
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2024-02-29');
    $next = calculateNextPaymentDate($date, 'Monthly', 24);
    if (assertDateEquals('2026-02-28', $next, 'Feb 29 + 24 months (2 years, non-leap)')) {
        $passed++;
    }
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2024-02-29');
    $next = calculateNextPaymentDate($date, 'Monthly', 48);
    if (assertDateEquals('2028-02-29', $next, 'Feb 29 + 48 months (4 years, leap year)')) {
        $passed++;
    }
    
    echo "\n=== Test: Feb 29 Yearly, consecutive years ===\n";
    $date = DateTime::createFromFormat('Y-m-d', '2024-02-29');
    echo "Start: " . $date->format('Y-m-d') . "\n";
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Yearly', 1);
    if (assertDateEquals('2025-02-28', $date, '  Step 1: 2024-02-29 -> 2025-02-28 (non-leap)')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Yearly', 1);
    if (assertDateEquals('2026-02-28', $date, '  Step 2: 2025-02-28 -> 2026-02-28 (non-leap)')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Yearly', 1);
    if (assertDateEquals('2027-02-28', $date, '  Step 3: 2026-02-28 -> 2027-02-28 (non-leap)')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Yearly', 1);
    if (assertDateEquals('2028-02-29', $date, '  Step 4: 2027-02-28 -> 2028-02-29 (leap year!)')) {
        $passed++;
    }
    
    $total++;
    $date = calculateNextPaymentDate($date, 'Yearly', 1);
    if (assertDateEquals('2029-02-28', $date, '  Step 5: 2028-02-29 -> 2029-02-28 (non-leap)')) {
        $passed++;
    }
    
    echo "\n--------------------------------------\n";
    echo "Test Group 3: Custom Cycles\n";
    echo "--------------------------------------\n\n";
    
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
    
    echo "\n--------------------------------------\n";
    echo "Test Group 4: Daily and Weekly\n";
    echo "--------------------------------------\n\n";
    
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
    
    echo "\n--------------------------------------\n";
    echo "Test Group 5: Backward Calculation\n";
    echo "--------------------------------------\n\n";
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2024-02-29');
    $prev = calculatePreviousPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-01-29', $prev, 'Feb 29 - 1 month (backward calculation)')) {
        $passed++;
    }
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2024-04-30');
    $prev = calculatePreviousPaymentDate($date, 'Monthly', 1);
    if (assertDateEquals('2024-03-30', $prev, 'Apr 30 - 1 month')) {
        $passed++;
    }
    
    $total++;
    $date = DateTime::createFromFormat('Y-m-d', '2025-02-28');
    $prev = calculatePreviousPaymentDate($date, 'Yearly', 1);
    if (assertDateEquals('2024-02-29', $prev, 'Feb 28, 2025 - 1 year (to leap year Feb 29)')) {
        $passed++;
    }
    
    echo "\n--------------------------------------\n";
    echo "Test Group 6: Payment Dates in Range\n";
    echo "--------------------------------------\n\n";
    
    $total++;
    $reference = DateTime::createFromFormat('Y-m-d', '2024-01-31');
    $dates = getPaymentDatesInMonth(2024, 2, CYCLE_MONTHLY, 1, $reference);
    echo "Test: Jan 31 monthly, check Feb 2024 payments\n";
    echo "       Expected: 2024-02-29\n";
    echo "       Got: " . implode(', ', array_map(function($d) { return $d->format('Y-m-d'); }, $dates)) . "\n";
    if (count($dates) === 1 && $dates[0]->format('Y-m-d') === '2024-02-29') {
        echo "       [PASS]\n\n";
        $passed++;
    } else {
        echo "       [FAIL]\n\n";
    }
    
    $total++;
    $reference = DateTime::createFromFormat('Y-m-d', '2024-01-31');
    $dates = getPaymentDatesInMonth(2025, 2, CYCLE_MONTHLY, 1, $reference);
    echo "Test: Jan 31 monthly, check Feb 2025 payments (non-leap)\n";
    echo "       Expected: 2025-02-28\n";
    echo "       Got: " . implode(', ', array_map(function($d) { return $d->format('Y-m-d'); }, $dates)) . "\n";
    if (count($dates) === 1 && $dates[0]->format('Y-m-d') === '2025-02-28') {
        echo "       [PASS]\n\n";
        $passed++;
    } else {
        echo "       [FAIL]\n\n";
    }
    
    $total++;
    $reference = DateTime::createFromFormat('Y-m-d', '2024-01-15');
    $dates = getPaymentDatesInMonth(2024, 3, CYCLE_MONTHLY, 1, $reference);
    echo "Test: 15th monthly, check Mar 2024 payments\n";
    echo "       Expected: 2024-03-15\n";
    echo "       Got: " . implode(', ', array_map(function($d) { return $d->format('Y-m-d'); }, $dates)) . "\n";
    if (count($dates) === 1 && $dates[0]->format('Y-m-d') === '2024-03-15') {
        echo "       [PASS]\n\n";
        $passed++;
    } else {
        echo "       [FAIL]\n\n";
    }
    
    $total++;
    $reference = DateTime::createFromFormat('Y-m-d', '2024-01-01');
    $dates = getPaymentDatesInMonth(2024, 1, CYCLE_DAILY, 15, $reference);
    echo "Test: Every 15 days starting Jan 1, check Jan 2024 payments\n";
    echo "       Expected: 2024-01-01, 2024-01-16, 2024-01-31\n";
    echo "       Got: " . implode(', ', array_map(function($d) { return $d->format('Y-m-d'); }, $dates)) . "\n";
    $expected = ['2024-01-01', '2024-01-16', '2024-01-31'];
    $actual = array_map(function($d) { return $d->format('Y-m-d'); }, $dates);
    if (count($dates) === 3 && $expected === $actual) {
        echo "       [PASS]\n\n";
        $passed++;
    } else {
        echo "       [FAIL]\n\n";
    }
    
    $total++;
    $reference = DateTime::createFromFormat('Y-m-d', '2024-01-30');
    $dates = getPaymentDatesInMonth(2024, 2, CYCLE_MONTHLY, 1, $reference);
    echo "Test: Jan 30 monthly (not EOM), check Feb 2024 payments\n";
    echo "       Expected: 2024-02-29\n";
    echo "       Got: " . implode(', ', array_map(function($d) { return $d->format('Y-m-d'); }, $dates)) . "\n";
    if (count($dates) === 1 && $dates[0]->format('Y-m-d') === '2024-02-29') {
        echo "       [PASS]\n\n";
        $passed++;
    } else {
        echo "       [FAIL]\n\n";
    }
    
    $total++;
    $reference = DateTime::createFromFormat('Y-m-d', '2024-02-29');
    $dates = getPaymentDatesInMonth(2025, 2, CYCLE_YEARLY, 1, $reference);
    echo "Test: Feb 29 yearly, check Feb 2025 payments (non-leap)\n";
    echo "       Expected: 2025-02-28\n";
    echo "       Got: " . implode(', ', array_map(function($d) { return $d->format('Y-m-d'); }, $dates)) . "\n";
    if (count($dates) === 1 && $dates[0]->format('Y-m-d') === '2025-02-28') {
        echo "       [PASS]\n\n";
        $passed++;
    } else {
        echo "       [FAIL]\n\n";
    }
    
    echo "\n--------------------------------------\n";
    echo "Test Group 7: Non-end-of-month dates\n";
    echo "--------------------------------------\n\n";
    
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
    
    echo "\n======================================\n";
    echo "  Summary: $passed / $total tests passed\n";
    echo "======================================\n";
    
    return $passed === $total;
}

$success = runTests();
exit($success ? 0 : 1);
