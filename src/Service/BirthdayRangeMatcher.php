<?php

namespace App\Service;

use DateTimeImmutable;

final class BirthdayRangeMatcher
{
    public function isInRange(DateTimeImmutable $birthday, ?DateTimeImmutable $dateFrom, ?DateTimeImmutable $dateTo): bool
    {
        $birthdayMonthDay = (int) $birthday->format('md');
        $startMonthDay = null !== $dateFrom ? (int) $dateFrom->format('md') : null;
        $endMonthDay = null !== $dateTo ? (int) $dateTo->format('md') : null;

        if (null !== $startMonthDay && null !== $endMonthDay) {
            if ($startMonthDay <= $endMonthDay) {
                return $birthdayMonthDay >= $startMonthDay && $birthdayMonthDay <= $endMonthDay;
            }

            return $birthdayMonthDay >= $startMonthDay || $birthdayMonthDay <= $endMonthDay;
        }

        if (null !== $startMonthDay) {
            return $birthdayMonthDay >= $startMonthDay;
        }

        if (null !== $endMonthDay) {
            return $birthdayMonthDay <= $endMonthDay;
        }

        return true;
    }
}
