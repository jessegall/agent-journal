<?php

declare(strict_types=1);

namespace Tests\Machinery\Agents;

use App\Agents\Data\AgentToolCallListItemData;
use App\Agents\Data\AgentToolCallsInput;
use App\Http\Loaders\Agents\AgentToolCallsLoader;
use App\Projects\Exceptions\ModelMissing;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An agent's tool call log lists its calls newest first under the agent's name, each with its tool, outcome and
 * duration and no JSON; an agent the viewer cannot find has no log to read.
 */
#[TestsMachinery(AgentToolCallsLoader::class)]
final class AgentToolCallsLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_log_lists_the_agents_calls_newest_first_under_its_name(): void
    {
        $start = $this->journal->owner()->signedStart('Planner');
        $this->journal->mcpTool($start, 'projects_list', []);
        $this->journal->mcpTool($start, 'projects_list', ['unknown' => 'value']);
        $this->journal->actAs('Owner');

        $log = $this->app->make(AgentToolCallsLoader::class)(AgentToolCallsInput::validateAndCreate([
            'agentId' => $this->journal->agentCalled('Planner')->id,
        ]));

        $actual = array_map(fn (AgentToolCallListItemData $call) => [$call->isRefused, $call->tool], $log->items);
        $this->assertSame(
            [[true, 'projects_list'], [false, 'projects_list']],
            $actual,
        );
        $this->assertSame('Planner', $log->agentName);
    }

    public function test_an_unknown_agent_has_no_log(): void
    {
        $this->journal->owner()->actAs('Owner');
        $this->expectException(ModelMissing::class);

        $this->app->make(AgentToolCallsLoader::class)(AgentToolCallsInput::validateAndCreate([
            'agentId' => '01m8svbgmhvbpktz0d9sehacgb',
        ]));
    }
}
