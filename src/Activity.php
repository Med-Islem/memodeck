<?php
declare(strict_types=1);

final class Activity
{
    /**
     * Turns "days that have reviews" into a complete list of the last $days days.
     *
     * @param array<string,int|string> $counts 'Y-m-d' => number of reviews
     * @return array<int,array{date:string,label:string,full:string,count:int,today:bool}> oldest first
     */
    public static function lastDays(array $counts, string $today, int $days = 14): array
    {
        $end    = new DateTimeImmutable($today);
        $points = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $day = $end->modify("-{$i} days");
            $key = $day->format('Y-m-d');

            $points[] = [
                'date'  => $key,
                'label' => $day->format('j'),        // 6
                'full'  => $day->format('D j M'),    // Sun 6 Dec
                'count' => (int)($counts[$key] ?? 0),
                'today' => $i === 0,
            ];
        }
        return $points;
    }
}