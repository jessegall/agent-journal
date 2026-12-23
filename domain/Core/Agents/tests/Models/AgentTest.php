<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Models;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(Agent::class)]
final class AgentTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_a_list_of_four_native_subagents_asks_no_more_than_a_list_of_one(): void
    {
        $runId = $this->runOf($this->host()->actorId, 'claude');

        $this->play($runId, 'claude', 'subagent start', 'child-1');

        $ofOne = $this->queriesForAgents(2);

        foreach (['child-2', 'child-3', 'child-4'] as $childId) {
            $this->play($runId, 'claude', 'subagent start', $childId);
        }

        $this->assertSame($ofOne, $this->queriesForAgents(5));
    }

    /**
     * How many queries the list of every agent takes, which holds the expected number of them.
     */
    private function queriesForAgents(int $expected): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $agents = $this->domain(AgentsApi::class)->findMany(AgentFilters::all()->limit(10));

        DB::disableQueryLog();

        $this->assertCount($expected, $agents);

        return count(DB::getQueryLog());
    }
}
