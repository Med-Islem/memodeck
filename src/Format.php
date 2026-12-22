<?php
declare(strict_types=1);

/** Small pure formatting helpers used by the statistics pages. */
final class Format
{
    /** Whole-number percentage, or null when there is nothing to divide by. */
    public static function percent(int|string|null $part, int|string|null $total): ?int
    {
        $total = (int)$total;
        if ($total <= 0) {
            return null;
        }
        return (int)round(100 * (int)$part / $total);
    }

    /** "never", "today", "yesterday" or "N days ago" for a 'Y-m-d H:i:s' string. */
    public static function relativeDay(?string $datetime, ?DateTimeImmutable $now = null): string
    {
        if ($datetime === null || $datetime === '') {
            return 'never';
        }
        $now  ??= new DateTimeImmutable('now');
        $then   = new DateTimeImmutable($datetime);
        $days   = (int)$then->setTime(0, 0)->diff($now->setTime(0, 0))->format('%r%a');

        if ($days <= 0) { return 'today'; }
        if ($days === 1) { return 'yesterday'; }
        return $days . ' days ago';
    }
}
