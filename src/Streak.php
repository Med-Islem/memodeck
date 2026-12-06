<?php
declare(strict_types=1);

final class Streak
{
    /**
     * @param string[] $days  review days as 'Y-m-d', any order, duplicates allowed
     * @param string   $today 'Y-m-d'
     */
    public static function current(array $days, string $today): int
    {
        $set    = array_flip($days);
        $cursor = new DateTimeImmutable($today);

        // Not studied yet today? The streak can still be alive through yesterday.
        if (!isset($set[$cursor->format('Y-m-d')])) {
            $cursor = $cursor->modify('-1 day');
        }

        $count = 0;
        while (isset($set[$cursor->format('Y-m-d')])) {
            $count++;
            $cursor = $cursor->modify('-1 day');
        }
        return $count;
    }
}