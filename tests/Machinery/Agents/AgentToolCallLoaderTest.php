<?php

declare(strict_types=1);

namespace Tests\Machinery\Agents;

use App\Agents\Data\AgentToolCallInput;
use App\Agents\Data\AgentToolCallsInput;
use App\Http\Loaders\Agents\AgentToolCallLoader;
use App\Http\Loaders\Agents\AgentToolCallsLoader;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * An opened line of an agent's tool call log gives the arguments the agent sent and the reply it got; a call is read
 * only under the agent that made it.
 */
#[TestsMachinery(AgentToolCallLoader::class)]
final class AgentToolCallLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_opened_call_gives_its_arguments_and_reply(): void
    {
        $response = $this->journal->mcpTool($this->journal->owner()->signedStart('Planner'), 'projects_list', []);
        $this->journal->actAs('Owner');

        $call = $this->app->make(AgentToolCallLoader::class)(AgentToolCallInput::validateAndCreate([
            'agentId' => $this->journal->agentCalled('Planner')->id,
            'callId' => $this->onlyCallOf('Planner'),
        ]));

        $this->assertSame('{}', $call->arguments);
        $this->assertSame($response->json('result.content.0.text'), $call->reply);
    }

    public function test_a_call_is_not_read_under_another_agent(): void
    {
        $this->journal->mcpTool($this->journal->owner()->signedStart('Planner'), 'projects_list', []);
        $this->journal->idleAgent('Reviewer')->actAs('Owner');
        $this->expectException(ModelNotFoundException::class);

        $this->app->make(AgentToolCallLoader::class)(AgentToolCallInput::validateAndCreate([
            'agentId' => $this->journal->agentCalled('Reviewer')->id,
            'callId' => $this->onlyCallOf('Planner'),
        ]));
    }

    private function onlyCallOf(string $agent): string
    {
        return $this->app->make(AgentToolCallsLoader::class)(AgentToolCallsInput::validateAndCreate([
            'agentId' => $this->journal->agentCalled($agent)->id,
        ]))->items[0]->id;
    }
}
