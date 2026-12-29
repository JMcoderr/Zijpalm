<?php

namespace App;

use Carbon\CarbonImmutable;

enum ActivityRecurrence: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';

    public function label(int $interval): string
    {
        return match ($this) {
            self::Day => $interval === 1 ? 'Elke dag' : "Elke {$interval} dagen",
            self::Week => $interval === 1 ? 'Elke week' : "Elke {$interval} weken",
            self::Month => $interval === 1 ? 'Elke maand' : "Elke {$interval} maanden",
            self::Year => $interval === 1 ? 'Elk jaar' : "Elke {$interval} jaar",
        };
    }

    public function nextDate(CarbonImmutable $start, CarbonImmutable $today, int $interval): CarbonImmutable
    {
        if ($start->gte($today)) {
            return $start;
        }

        $days = (int) $start->diffInDays($today);
        $elapsed = match ($this) {
            self::Day => $days,
            self::Week => intdiv($days, 7),
            self::Month => ($today->year - $start->year) * 12 + $today->month - $start->month,
            self::Year => $today->year - $start->year,
        };

        $occurrence = fn (int $offset): CarbonImmutable => match ($this) {
            self::Day => $start->addDays($offset),
            self::Week => $start->addWeeks($offset),
            self::Month => $start->addMonthsNoOverflow($offset),
            self::Year => $start->addYearsNoOverflow($offset),
        };

        // Calculate from the original date so a short month does not shift later occurrences.
        $offset = intdiv($elapsed, $interval) * $interval;
        $date = $occurrence($offset);

        return $date->lt($today) ? $occurrence($offset + $interval) : $date;
    }
}
