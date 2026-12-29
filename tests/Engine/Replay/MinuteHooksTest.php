<?php

declare(strict_types=1);

namespace Tests\Engine\Replay;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Models\DriverRun;
use Tests\Hooks\MinuteHooks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MinuteHooks::class)]
final class MinuteHooksTest extends EngineTestCase
{
    public function test_the_hooks_of_started_agents_are_expected_apart_from_those_of_played_ones(): void
    {
        $agents = [
            ['actor' => 'one', 'hooks' => [['event' => 'Stop'], ['event' => 'Stop']]],
            ['actor' => 'two', 'hooks' => [['event' => 'PreToolUse']]],
        ];

        $expected = MinuteHooks::expected($agents, [['actor' => 'two', 'role' => 'Builder']], 7);

        $this->assertSame(
            ['actors' => ['one'], 'roles' => ['Builder'], 'played' => ['Stop'], 'started' => ['PreToolUse'], 'since' => 7],
            $expected,
        );
    }

    public function test_a_kind_the_journal_holds_no_hook_of_is_missing(): void
    {
        $actorId = $this->actor()->actorId();
        $since = time() - 60;

        $run = $this->dispatch(
            new CreateDriverRunCommand($actorId, 'inbox:made-up', DriverRun::hashOf('made-up'), StreamJsonDriver::class),
        );

        $call = new HookCall('Stop', [], ToolType::Journal);

        $this->dispatch(new RecordHookCallCommand($run->id, $call, HookResponse::neutral()));

        $missing = $this->app->make(MinuteHooks::class)->missing([
            'actors' => [$actorId],
            'roles' => ['Builder'],
            'played' => ['Stop', 'SessionStart'],
            'started' => ['PreToolUse'],
            'since' => $since,
        ]);

        $this->assertSame(
            ['SessionStart, of the agents that were played', 'PreToolUse, of the agents that were started'],
            $missing,
        );
    }
}
