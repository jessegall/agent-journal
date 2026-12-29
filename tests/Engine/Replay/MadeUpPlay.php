<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use Tests\Hooks\Counting\HeldCounts;
use Tests\Hooks\Counting\WorkCounts;

/**
 * A made-up report of a play, with one tool that was called ten times.
 */
trait MadeUpPlay
{
    /**
     * @param  int  $queries  what the ten calls took together
     * @param  int  $all  the queries of the whole play
     * @param  array<string, int>  $refusals
     * @param  list<string>  $missingHooks
     * @param  array<string, int>  $toolErrors
     * @param  array<string, int>  $code  the queries by the line that asked
     * @return array<string, mixed>
     */
    private function madeUpPlay(
        int $queries = 100,
        int $all = 1_000,
        array $refusals = [],
        array $missingHooks = [],
        array $toolErrors = [],
        array $code = [],
    ): array {
        return [
            'recording' => 'made-up',
            'refusals' => $refusals,
            'missingHooks' => $missingHooks,
            'counts' => ['containers made, an agent' => '2', 'most connections waiting for a lock' => '5'],
            'work' => [
                WorkCounts::TOTALS => ['queries' => $all, 'requests answered' => 40, 'milliseconds of processor' => 9],
                WorkCounts::COSTS => ['tool tasks_index' => [WorkCounts::TIMES => 10, 'queries' => $queries]],
                HeldCounts::TOOL_ERRORS => $toolErrors,
                'queries by the code that asked' => $code,
            ],
        ];
    }
}
