<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Expands the free-text schedules the user enters during setup ("Every month on
 * day 15", "Every Friday", "Every 2 weeks from 2026-09-04") into concrete dates.
 *
 * PeraFlow never asks the user to maintain a calendar by hand, so every date the
 * timeline shows is produced here from the rules stored in Settings.
 */
class Recurrence
{
    /**
     * Every occurrence of a schedule between two dates, inclusive.
     *
     * @return Collection<int, Carbon>
     */
    public static function between(?string $rule, ?string $frequency, Carbon $from, Carbon $to): Collection
    {
        $rule = $rule ?? '';

        // "Every month on day 15 and day 30" is two monthly series.
        if (preg_match('/day (\d{1,2}) and day (\d{1,2})/i', $rule, $matches)) {
            return self::monthly((int) $matches[1], $from, $to)
                ->merge(self::monthly((int) $matches[2], $from, $to))
                ->sort()
                ->values();
        }

        if (preg_match('/from (\d{4}-\d{2}-\d{2})/', $rule, $matches)) {
            return self::everyNDays(Carbon::parse($matches[1]), 14, $from, $to);
        }

        if (($weekday = self::extractWeekday($rule)) !== null) {
            return self::weekly($weekday, $from, $to);
        }

        if (($day = self::extractDayOfMonth($rule)) !== null) {
            return self::monthly($day, $from, $to);
        }

        // No parseable date in the rule, so fall back to the frequency alone and
        // anchor the series to today.
        return match ($frequency) {
            'Weekly' => self::everyNDays($from, 7, $from, $to),
            'Every 2 weeks' => self::everyNDays($from, 14, $from, $to),
            'Monthly' => self::monthly((int) $from->day, $from, $to),
            default => collect(),
        };
    }

    /**
     * The first occurrence of a schedule on or after the given date.
     */
    public static function next(?string $rule, ?string $frequency, Carbon $from, int $horizonDays = 400): ?Carbon
    {
        return self::between($rule, $frequency, $from, $from->copy()->addDays($horizonDays))->first();
    }

    /**
     * The calendar periods a budget runs over, from the one containing $from.
     *
     * Weeks start on Monday and months on the 1st, so a period stays put as the
     * days pass instead of restarting every time the forecast is viewed.
     * $anchor decides which weeks a fortnightly budget starts on.
     *
     * @return Collection<int, array{0: Carbon, 1: Carbon}> First day, and the first day of the next period.
     */
    public static function periods(?string $frequency, Carbon $anchor, Carbon $from, Carbon $to): Collection
    {
        $start = match ($frequency) {
            'Weekly', 'Every 2 weeks' => $from->copy()->startOfWeek(Carbon::MONDAY),
            'Monthly' => $from->copy()->startOfMonth(),
            default => null,
        };

        if ($start === null) {
            return collect();
        }

        if ($frequency === 'Every 2 weeks') {
            $weeks = (int) round($anchor->copy()->startOfWeek(Carbon::MONDAY)->diffInDays($start) / 7);

            if ($weeks % 2 !== 0) {
                $start->subWeek();
            }
        }

        $periods = collect();

        while ($start->lte($to)) {
            $next = match ($frequency) {
                'Weekly' => $start->copy()->addWeek(),
                'Every 2 weeks' => $start->copy()->addWeeks(2),
                'Monthly' => $start->copy()->addMonth(),
            };

            $periods->push([$start, $next]);
            $start = $next;
        }

        return $periods;
    }

    /**
     * @return Collection<int, Carbon>
     */
    private static function monthly(int $day, Carbon $from, Carbon $to): Collection
    {
        $dates = collect();
        $cursor = $from->copy()->startOfMonth();

        while ($cursor->lte($to)) {
            // Clamp so "day 31" still lands on the last day of a short month.
            $date = $cursor->copy()->addDays(min($day, $cursor->daysInMonth) - 1);

            if ($date->betweenIncluded($from, $to)) {
                $dates->push($date);
            }

            $cursor->addMonthNoOverflow();
        }

        return $dates->values();
    }

    /**
     * @return Collection<int, Carbon>
     */
    private static function weekly(int $weekday, Carbon $from, Carbon $to): Collection
    {
        $cursor = $from->copy();
        while ((int) $cursor->dayOfWeek !== $weekday) {
            $cursor->addDay();
        }

        return self::everyNDays($cursor, 7, $from, $to);
    }

    /**
     * @return Collection<int, Carbon>
     */
    private static function everyNDays(Carbon $anchor, int $interval, Carbon $from, Carbon $to): Collection
    {
        $cursor = $anchor->copy();

        // Walk the anchor into the window from either side.
        while ($cursor->lt($from)) {
            $cursor->addDays($interval);
        }
        while ($cursor->copy()->subDays($interval)->gte($from)) {
            $cursor->subDays($interval);
        }

        $dates = collect();
        while ($cursor->lte($to)) {
            $dates->push($cursor->copy());
            $cursor->addDays($interval);
        }

        return $dates;
    }

    private static function extractWeekday(string $text): ?int
    {
        $days = [
            'sunday' => 0, 'monday' => 1, 'tuesday' => 2, 'wednesday' => 3,
            'thursday' => 4, 'friday' => 5, 'saturday' => 6,
        ];
        $text = strtolower($text);

        foreach ($days as $name => $number) {
            if (str_contains($text, $name)) {
                return $number;
            }
        }

        return null;
    }

    private static function extractDayOfMonth(string $text): ?int
    {
        if (preg_match('/\b(\d{1,2})(?:st|nd|rd|th)?\b/', $text, $matches)) {
            $day = (int) $matches[1];
            if ($day >= 1 && $day <= 31) {
                return $day;
            }
        }

        return null;
    }
}
