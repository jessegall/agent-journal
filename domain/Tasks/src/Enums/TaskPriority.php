<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The named priorities of a task, ten apart, so a number between two of them puts a task just above or below the others.
 */
enum TaskPriority: int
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
     * Whether it stands out enough to show beside a task in a list: high or critical.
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
            self::Low => __('tasks.priority.label.low'),
            self::Normal => __('tasks.priority.label.normal'),
            self::High => __('tasks.priority.label.high'),
            self::Critical => __('tasks.priority.label.critical'),
        };
    }
}
