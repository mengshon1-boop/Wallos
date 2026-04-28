<?php

define('CYCLE_DAILY', 1);
define('CYCLE_WEEKLY', 2);
define('CYCLE_MONTHLY', 3);
define('CYCLE_YEARLY', 4);

function getCycleName($cycleId)
{
    switch ($cycleId) {
        case CYCLE_DAILY:
            return 'Daily';
        case CYCLE_WEEKLY:
            return 'Weekly';
        case CYCLE_MONTHLY:
            return 'Monthly';
        case CYCLE_YEARLY:
            return 'Yearly';
        default:
            return 'Monthly';
    }
}

function getLastDayOfMonth($year, $month)
{
    return (int) date('t', mktime(0, 0, 0, $month, 1, $year));
}

function addMonthsPreservingEndOfMonth(DateTime $date, $months)
{
    $result = clone $date;
    $originalDay = (int) $result->format('j');
    $originalMonth = (int) $result->format('n');
    $originalYear = (int) $result->format('Y');
    
    $isEndOfMonth = ($originalDay === getLastDayOfMonth($originalYear, $originalMonth));
    
    $newMonth = $originalMonth + $months;
    $newYear = $originalYear;
    
    while ($newMonth > 12) {
        $newMonth -= 12;
        $newYear++;
    }
    while ($newMonth < 1) {
        $newMonth += 12;
        $newYear--;
    }
    
    $maxDay = getLastDayOfMonth($newYear, $newMonth);
    
    if ($isEndOfMonth) {
        $newDay = $maxDay;
    } else {
        $newDay = min($originalDay, $maxDay);
    }
    
    $result->setDate($newYear, $newMonth, $newDay);
    
    return $result;
}

function addYearsPreservingEndOfMonth(DateTime $date, $years)
{
    $result = clone $date;
    $originalDay = (int) $result->format('j');
    $originalMonth = (int) $result->format('n');
    $originalYear = (int) $result->format('Y');
    
    $isEndOfMonth = ($originalDay === getLastDayOfMonth($originalYear, $originalMonth));
    $isLeapDay = ($originalMonth === 2 && $originalDay === 29);
    
    $newYear = $originalYear + $years;
    
    $maxDay = getLastDayOfMonth($newYear, $originalMonth);
    
    if ($isLeapDay) {
        if ($maxDay === 29) {
            $newDay = 29;
        } else {
            $newDay = 28;
        }
    } elseif ($isEndOfMonth) {
        $newDay = $maxDay;
    } else {
        $newDay = min($originalDay, $maxDay);
    }
    
    $result->setDate($newYear, $originalMonth, $newDay);
    
    return $result;
}

function calculateNextPaymentDate(DateTime $currentDate, $cycle, $frequency = 1)
{
    $cycleName = is_string($cycle) ? $cycle : getCycleName($cycle);
    $result = clone $currentDate;
    
    switch ($cycleName) {
        case 'Daily':
            $result->modify("+{$frequency} days");
            break;
        case 'Weekly':
            $result->modify("+{$frequency} weeks");
            break;
        case 'Monthly':
            $result = addMonthsPreservingEndOfMonth($result, $frequency);
            break;
        case 'Yearly':
            $result = addYearsPreservingEndOfMonth($result, $frequency);
            break;
        default:
            $result = addMonthsPreservingEndOfMonth($result, $frequency);
    }
    
    return $result;
}

function calculatePreviousPaymentDate(DateTime $currentDate, $cycle, $frequency = 1)
{
    $cycleName = is_string($cycle) ? $cycle : getCycleName($cycle);
    $result = clone $currentDate;
    
    switch ($cycleName) {
        case 'Daily':
            $result->modify("-{$frequency} days");
            break;
        case 'Weekly':
            $result->modify("-{$frequency} weeks");
            break;
        case 'Monthly':
            $result = addMonthsPreservingEndOfMonth($result, -$frequency);
            break;
        case 'Yearly':
            $result = addYearsPreservingEndOfMonth($result, -$frequency);
            break;
        default:
            $result = addMonthsPreservingEndOfMonth($result, -$frequency);
    }
    
    return $result;
}

function getPaymentDatesInRange(DateTime $startDate, DateTime $endDate, $cycle, $frequency = 1, DateTime $referenceDate = null)
{
    $dates = [];
    $cycleName = is_string($cycle) ? $cycle : getCycleName($cycle);
    
    $currentDate = $referenceDate ? clone $referenceDate : clone $startDate;
    
    while ($currentDate > $startDate) {
        $currentDate = calculatePreviousPaymentDate($currentDate, $cycleName, $frequency);
    }
    
    while ($currentDate <= $endDate) {
        if ($currentDate >= $startDate && $currentDate <= $endDate) {
            $dates[] = clone $currentDate;
        }
        $currentDate = calculateNextPaymentDate($currentDate, $cycleName, $frequency);
    }
    
    return $dates;
}

function getPaymentDatesInMonth($year, $month, $cycle, $frequency = 1, DateTime $referenceDate = null)
{
    $startOfMonth = DateTime::createFromFormat('Y-n-j', "{$year}-{$month}-1");
    $startOfMonth->setTime(0, 0, 0);
    
    $endOfMonth = clone $startOfMonth;
    $endOfMonth->modify('last day of this month');
    $endOfMonth->setTime(23, 59, 59);
    
    return getPaymentDatesInRange($startOfMonth, $endOfMonth, $cycle, $frequency, $referenceDate);
}
