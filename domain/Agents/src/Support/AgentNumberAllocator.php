<?php

declare(strict_types=1);

namespace Domain\Agents\Support;

use Illuminate\Support\Facades\DB;

/**
 * Gives a new agent its number: the next value of the agents' own sequence, journal-wide, never given twice.
 */
final class AgentNumberAllocator
{
    public static function next(): int
    {
        return (int) DB::selectOne("select nextval('agents_number_seq') as number")->number;
    }
}
