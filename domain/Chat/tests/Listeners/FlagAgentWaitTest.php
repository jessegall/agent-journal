<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\FlagAgentWait;
use Domain\Chat\Support\AgentWaitCache;
use Domain\Core\Agents\Commands\StartAgentWait\StartAgentWaitCommand;
use Domain\Core\Agents\Data\StartAgentWaitData;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use PhpOption\None;

#[ListenerTest(FlagAgentWait::class)]
final class FlagAgentWaitTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    private const string COMMAND = 'npm test';

    private const string TITLE = 'the test suite';

    public function test_what_an_agent_waits_for_is_kept_until_the_wait_ends(): void
    {
        $actorId = $this->agentOn($this->codexAccount('Waits'))->actorId;
        $segments = [WrappedSegmentData::from(['id' => self::SEGMENT, 'text' => self::COMMAND])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', self::COMMAND, self::COMMAND, $segments));

        $this->dispatch(new RecordShellSegmentSignalCommand(self::SEGMENT, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        $waits = $this->app->make(AgentWaitCache::class);

        $this->asActor($actorId, fn () => $this->dispatch(new StartAgentWaitCommand(StartAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]), None::create())));

        $this->assertSame(self::TITLE, $waits->waitOf($actorId)->get());

        $call = new HookCall('SessionStart', '', None::create(), [], ToolType::Other, None::create());

        $this->dispatch(new ListenHookCommand($actorId, $call));

        $this->assertTrue($waits->waitOf($actorId)->isEmpty());
    }
}
