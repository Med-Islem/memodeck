<?php
declare(strict_types=1);

final class Sm2
{
    public const MIN_EASE = 1.3;

    /** Rating label => SM-2 quality. */
    public const QUALITY = [
        'again' => 0,
        'hard'  => 3,
        'good'  => 4,
        'easy'  => 5,
    ];

    /** State of a card that has never been reviewed. */
    public static function initialState(?DateTimeImmutable $today = null): array
    {
        $today ??= new DateTimeImmutable('today');
        return [
            'repetitions'   => 0,
            'interval_days' => 0,
            'ease_factor'   => 2.5,
            'due_date'      => $today->format('Y-m-d'),
        ];
    }

    /**
     * Pure function: no database, no session, no output.
     * Takes the current state and a quality (0-5), returns the new state.
     */
    public static function next(array $state, int $quality, ?DateTimeImmutable $today = null): array
    {
        if ($quality < 0 || $quality > 5) {
            throw new InvalidArgumentException('Quality must be between 0 and 5.');
        }

        $today ??= new DateTimeImmutable('today');

        $repetitions = (int)$state['repetitions'];
        $interval    = (int)$state['interval_days'];
        $ease        = (float)$state['ease_factor'];

        if ($quality < 3) {
            // Failed: start over.
            $repetitions = 0;
            $interval    = 1;
        } else {
            // Successful: the interval depends on repetitions BEFORE this review.
            if ($repetitions === 0) {
                $interval = 1;
            } elseif ($repetitions === 1) {
                $interval = 6;
            } else {
                $interval = (int)round($interval * $ease);
            }
            $repetitions++;
        }

        // The ease factor is updated for every rating.
        $d    = 5 - $quality;
        $ease = $ease + (0.1 - $d * (0.08 + $d * 0.02));
        $ease = round(max(self::MIN_EASE, $ease), 2);

        return [
            'repetitions'   => $repetitions,
            'interval_days' => $interval,
            'ease_factor'   => $ease,
            'due_date'      => $today->modify("+{$interval} days")->format('Y-m-d'),
        ];
    }
}

/** Function form required by the spec: sm2(array $state, int $quality): array */
function sm2(array $state, int $quality, ?DateTimeImmutable $today = null): array
{
    return Sm2::next($state, $quality, $today);
}