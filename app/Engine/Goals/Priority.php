<?php

declare(strict_types=1);

namespace App\Engine\Goals;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Records\RecordReference;

/**
 * The named priorities of a goal, ten apart, so a number between two of them puts a goal just above or below the others.
 */
enum Priority: int
{
    use ComparesSelf;
    case Low = 10;
    case Normal = 20;
    case High = 30;
    case Critical = 40;

    /**
     * The lowest number a priority can have.
     */
    public const int LOWEST = 0;

    /**
     * The highest number a priority can have.
     */
    public const int PRIORITY_MAX = 50;

    /**
     * The place of a goal among goals, the lower first: critical ones, then by priority, then by record.
     *
     * @param  int  $priority
     * @param  RecordReference  $record
     * @return array{int, int, string, string}
     */
    public static function rankOf(int $priority, RecordReference $record): array
    {
        return [(int) ($priority < self::Critical->value), -$priority, $record->type, $record->id];
    }

    /**
     * The priority as users read it: the nearest one, and of two as near the lower.
     */
    public static function nearestTo(int $priority): self
    {
        $nearest = self::Low;

        foreach (self::cases() as $case) {
            if (abs($case->value - $priority) < abs($nearest->value - $priority)) {
                $nearest = $case;
            }
        }

        return $nearest;
    }

    /**
     * Whether it stands out enough to show beside a record in a list: high or critical.
     */
    public function isPressing(): bool
    {
        return $this === self::High || $this === self::Critical;
    }

    /**
     * The name as users read it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Low => __('core.priority.label.low'),
            self::Normal => __('core.priority.label.normal'),
            self::High => __('core.priority.label.high'),
            self::Critical => __('core.priority.label.critical'),
        };
    }
}
