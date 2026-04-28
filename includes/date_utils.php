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

function addMonthsPreservingAnchor(DateTime $date, $months)
{
    $result = clone $date;
    $currentDay = (int) $result->format('j');
    $currentMonth = (int) $result->format('n');
    $currentYear = (int) $result->format('Y');
    
    $daysInCurrentMonth = getLastDayOfMonth($currentYear, $currentMonth);
    $isEndOfMonth = ($currentDay === $daysInCurrentMonth);
    
    $newMonth = $currentMonth + $months;
    $newYear = $currentYear;
    
    while ($newMonth > 12) {
        $newMonth -= 12;
        $newYear++;
    }
    while ($newMonth < 1) {
        $newMonth += 12;
        $newYear--;
    }
    
    $maxDay = getLastDayOfMonth($newYear, $newMonth);
    
    if (!$isEndOfMonth) {
        $newDay = min($currentDay, $maxDay);
    } else {
        if ($currentDay === 31) {
            $newDay = $maxDay;
        } elseif ($currentDay === 30) {
            if ($maxDay >= 30) {
                $newDay = 30;
            } else {
                $newDay = $maxDay;
            }
        } else {
            if ($maxDay >= 30) {
                $newDay = 30;
            } else {
                $newDay = $maxDay;
            }
        }
    }
    
    $result->setDate($newYear, $newMonth, $newDay);
    
    return $result;
}

function addMonthsPreservingEndOfMonth(DateTime $date, $months)
{
    return addMonthsPreservingAnchor($date, $months);
}

function addYearsPreservingEndOfMonth(DateTime $date, $years)
{
    $result = clone $date;
    $currentDay = (int) $result->format('j');
    $currentMonth = (int) $result->format('n');
    $currentYear = (int) $result->format('Y');
    
    $isLeapDay = ($currentMonth === 2 && $currentDay === 29);
    
    $newYear = $currentYear + $years;
    
    $maxDay = getLastDayOfMonth($newYear, $currentMonth);
    
    if ($isLeapDay) {
        if ($maxDay === 29) {
            $newDay = 29;
        } else {
            $newDay = 28;
        }
    } else {
        $newDay = min($currentDay, $maxDay);
    }
    
    $result->setDate($newYear, $currentMonth, $newDay);
    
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
            $result = addMonthsPreservingAnchor($result, $frequency);
            break;
        case 'Yearly':
            $result = addYearsPreservingEndOfMonth($result, $frequency);
            break;
        default:
            $result = addMonthsPreservingAnchor($result, $frequency);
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
            $result = addMonthsPreservingAnchor($result, -$frequency);
            break;
        case 'Yearly':
            $result = addYearsPreservingEndOfMonth($result, -$frequency);
            break;
        default:
            $result = addMonthsPreservingAnchor($result, -$frequency);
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
