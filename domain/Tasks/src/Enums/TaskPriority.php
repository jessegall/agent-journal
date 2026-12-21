<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

/**
 * The named priorities of a task, ten apart, so a number between two of them puts a task just above or below the others.
 */
enum TaskPriority: int
{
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
    public const int HIGHEST = 50;

    /**
     * How far apart the priorities are that a user is offered.
     */
    private const int STEP = 5;

    /**
     * The priority as users read it: its name, or its number when it stands between two names.
     */
    public static function labelOf(int $priority): string
    {
        return self::tryFrom($priority)?->label() ?? (string) $priority;
    }

    /**
     * The priorities a user is offered, highest first, the given one among them.
     *
     * @return list<int>
     */
    public static function offeredWith(int $current): array
    {
        $offered = array_unique([$current, ...range(self::LOWEST, self::HIGHEST, self::STEP)]);

        rsort($offered);

        return $offered;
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
