<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use App\Engine\Options\Option;
use App\Engine\Options\None;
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
        return $this->routeOf(Option::fromValue(self::DESK));
    }

    public function nowhere(): string
    {
        return $this->routeOf();
    }

    /**
     * @param  Option<string>  $line
     */
    private function routeOf(Option $line = new None()): string
    {
        return match (true) {
            $line->select(self::DESK)->isDefined() => 'front desk',
            $line->select('hall')->isDefined(), $line->select('stairs')->isDefined() => 'hallway',
            default => 'operator',
        };
    }
}
