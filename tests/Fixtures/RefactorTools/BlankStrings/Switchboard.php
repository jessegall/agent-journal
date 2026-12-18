<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

/**
 * A switchboard that matches a line which defaults to a blank string against its values: the match asks the Option
 * for each value, and a missing line reaches the default arm.
 */
final class Switchboard
{
    /**
     * The line of the front desk.
     */
    private const string DESK = 'desk';

    public function desk(): string
    {
        return $this->routeOf(self::DESK);
    }

    public function nowhere(): string
    {
        return $this->routeOf();
    }

    private function routeOf(string $line = ''): string
    {
        return match ($line) {
            self::DESK => 'front desk',
            'hall', 'stairs' => 'hallway',
            default => 'operator',
        };
    }
}
