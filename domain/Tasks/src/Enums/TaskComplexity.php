<?php

declare(strict_types=1);

namespace Domain\Tasks\Enums;

/**
 * How hard a task is, from a line or two to a design with risk.
 */
enum TaskComplexity: int
{
    case VerySimple = 1;
    case Simple = 2;
    case Normal = 3;
    case Complex = 4;
    case VeryComplex = 5;

    /**
     * The number of the easiest task.
     */
    public const int LOWEST = self::VerySimple->value;

    /**
     * The number of the hardest task.
     */
    public const int HIGHEST = self::VeryComplex->value;

    /**
     * The name as users read it.
     */
    public function label(): string
    {
        return __("tasks.complexity.label.{$this->value}");
    }

    /**
     * What a task this hard asks, as users read it.
     */
    public function line(): string
    {
        return __("tasks.complexity.line.{$this->value}");
    }
}
