<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Mcp\JournalServer;
use App\Mcp\Tools\ReadStopTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadStopTool::class)]
final class ReadStopToolTest extends EngineTestCase
{
    public function test_an_agent_reads_why_its_newest_stop_was_refused_until_a_new_turn_starts(): void
    {
        $actor = $this->actor();

        $this->dispatch(new CreateDriverRunCommand(
            $actor->actorId(),
            '01JAAAAAAAAAAAAAAAAAAAAAAA',
            DriverRun::hashOf('a-token'),
            driver: StreamJsonDriver::class,
        ));

        $run = DriverRun::query()->sole();
        $this->app->make(CurrentRun::class)->enter($run->asResource());

        JournalServer::tool(ReadStopTool::class)->assertSee(__('core.mcp.tools.read_stop.nothing'));

        foreach (['Answer message 1.', 'Read the skill.'] as $reason) {
            $call = new HookCall('Stop', [], ToolType::Other);
            $refused = new HookResponse(HookDecision::Deny, new Some($reason));

            $this->dispatch(new RecordHookCallCommand($run->id, $call, $refused));
        }

        JournalServer::tool(ReadStopTool::class)->assertSee('Read the skill.')->assertDontSee('Answer message 1.');

        $prompt = new HookCall('UserPromptSubmit', [], ToolType::Other);

        $this->dispatch(new RecordHookCallCommand($run->id, $prompt, new HookResponse(HookDecision::Neutral)));

        JournalServer::tool(ReadStopTool::class)
            ->assertSee(__('core.mcp.tools.read_stop.nothing'))
            ->assertDontSee('Read the skill.');
    }
}
