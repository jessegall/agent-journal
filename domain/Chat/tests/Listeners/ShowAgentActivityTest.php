<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Shell\Commands\CreateShellSegments\CreateShellSegmentsCommand;
use App\Engine\Shell\Commands\UpdateShellSegment\UpdateShellSegmentCommand;
use App\Engine\Shell\Data\UpdateShellSegmentData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Listeners\ShowAgentActivity;
use Illuminate\Support\Facades\Event;

#[Tests(ShowAgentActivity::class)]
final class ShowAgentActivityTest extends EngineTestCase
{
    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    private const string SAMPLE_ARGUMENTS = 'test --filter=Login';

    public function test_a_started_segment_reaches_every_user_split_into_its_program_and_arguments(): void
    {
        $actorId = $this->actor()->getKey();
        $segments = [new WrappedSegmentData(self::SEGMENT, 'npm test --filter=Login')];
        $this->dispatch(new CreateShellSegmentsCommand($actorId, 'toolu_1', 'npm test --filter=Login', 'npm test --filter=Login', $segments));
        Event::fake([ChatAgentActivityShown::class]);

        $this->dispatch(new UpdateShellSegmentCommand(self::SEGMENT, new UpdateShellSegmentData(ShellSegmentSignal::Started, 1.0)));

        Event::assertDispatched(ChatAgentActivityShown::class, fn (ChatAgentActivityShown $shown) => $shown->activity->key === self::SEGMENT
            && $shown->activity->actorId === $actorId
            && $shown->activity->program === 'npm'
            && $shown->activity->arguments->get() === self::SAMPLE_ARGUMENTS
            && $shown->broadcastWith()['__inertia']['props'][ChatAgentActivityShown::PROP]['program'] === 'npm');
    }

    public function test_a_segment_no_longer_kept_reaches_nobody(): void
    {
        $this->actor();
        Event::fake([ChatAgentActivityShown::class]);

        $this->dispatch(new UpdateShellSegmentCommand('01JSEGMENTZZZZZZZZZZZZZZZZ', new UpdateShellSegmentData(ShellSegmentSignal::Started, 1.0)));

        Event::assertNotDispatched(ChatAgentActivityShown::class);
    }
}
