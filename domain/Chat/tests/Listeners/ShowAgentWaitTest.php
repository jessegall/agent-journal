<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Shell\Commands\CreateShellSegments\CreateShellSegmentsCommand;
use App\Engine\Shell\Commands\UpdateShellSegment\UpdateShellSegmentCommand;
use App\Engine\Shell\Data\UpdateShellSegmentData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\ShowAgentWait;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\Commands\CreateAgentWait\CreateAgentWaitCommand;
use Domain\Core\Agents\Data\CreateAgentWaitData;
use PhpOption\None;

#[Tests(ShowAgentWait::class)]
final class ShowAgentWaitTest extends EngineTestCase
{
    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    private const string COMMAND = 'npm test';

    private const string TITLE = 'the test suite';

    public function test_the_chat_shows_what_an_agent_waits_for_until_the_wait_ends(): void
    {
        $actorId = $this->domain(ActorsStore::class)->create()->id;
        $segments = [WrappedSegmentData::from(['id' => self::SEGMENT, 'text' => self::COMMAND])];
        $this->dispatch(new CreateShellSegmentsCommand($actorId, 'toolu_1', self::COMMAND, self::COMMAND, $segments));

        $this->dispatch(new UpdateShellSegmentCommand(self::SEGMENT, UpdateShellSegmentData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        $waits = $this->app->make(ShowAgentWait::class);

        $this->asActor($actorId, fn () => $this->dispatch(new CreateAgentWaitCommand(CreateAgentWaitData::from([
            'command' => self::COMMAND,
            'title' => self::TITLE,
        ]))));

        $this->assertSame(self::TITLE, $waits->waitOf($actorId)->get());

        $call = new HookCall('SessionStart', '', None::create(), [], ToolType::Other, None::create());
        $this->dispatch(new ListenHookCommand($actorId, $call));
        $this->assertTrue($waits->waitOf($actorId)->isEmpty());
    }
}
