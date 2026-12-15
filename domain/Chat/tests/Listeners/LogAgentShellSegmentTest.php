<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use App\Engine\Testing\Attributes\ListenerTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Listeners\LogAgentShellSegment;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Support\Facades\Event;

#[ListenerTest(LogAgentShellSegment::class)]
final class LogAgentShellSegmentTest extends EngineTestCase
{
    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    private const string SAMPLE_ARGUMENTS = 'test --filter=Login';

    public function test_a_started_segment_reaches_the_members_of_the_agent_s_chat_split_into_its_program_and_arguments(): void
    {
        $actorId = $this->agentInChat();
        $segments = [WrappedSegmentData::from(['id' => self::SEGMENT, 'text' => 'npm test --filter=Login'])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_1', 'npm test --filter=Login', 'npm test --filter=Login', $segments));

        Event::fake([ChatAgentActivityShown::class]);

        $this->dispatch(new RecordShellSegmentSignalCommand(self::SEGMENT, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        Event::assertDispatched(ChatAgentActivityShown::class, fn (ChatAgentActivityShown $shown) => $shown->recent[0]->key === self::SEGMENT
            && $shown->recent[0]->actorId === $actorId
            && $shown->recent[0]->program === 'npm'
            && $shown->recent[0]->arguments->get() === self::SAMPLE_ARGUMENTS
            && $shown->broadcastWith()['__inertia']['props'][ChatAgentActivityShown::PAGE_FIELD][0]['program'] === 'npm');
    }

    public function test_each_broadcast_carries_the_agents_latest_commands_newest_last(): void
    {
        $actorId = $this->agentInChat();
        $segmentId = '01JSEGMENTBBBBBBBBBBBBBBBB';

        $segments = [
            WrappedSegmentData::from(['id' => $segmentId, 'text' => 'ls']),
            WrappedSegmentData::from(['id' => self::SEGMENT, 'text' => 'npm test --filter=Login']),
        ];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_2', 'ls | npm test', 'ls | npm test', $segments));

        $this->dispatch(new RecordShellSegmentSignalCommand($segmentId, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        Event::fake([ChatAgentActivityShown::class]);

        $this->dispatch(new RecordShellSegmentSignalCommand(self::SEGMENT, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        Event::assertDispatched(ChatAgentActivityShown::class, fn (ChatAgentActivityShown $shown) => array_map(fn ($activity) => $activity->key, $shown->recent) === [
            $segmentId,
            self::SEGMENT,
        ]);
    }

    public function test_a_segment_without_a_program_shows_its_text_alone(): void
    {
        $actorId = $this->agentInChat();
        $segments = [WrappedSegmentData::from(['id' => self::SEGMENT, 'text' => 'STAGE=test'])];

        $this->dispatch(new RecordShellSegmentsCommand($actorId, 'toolu_3', 'STAGE=test && ls', 'STAGE=test && ls', $segments));

        Event::fake([ChatAgentActivityShown::class]);

        $this->dispatch(new RecordShellSegmentSignalCommand(self::SEGMENT, RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        Event::assertDispatched(ChatAgentActivityShown::class, fn (ChatAgentActivityShown $shown) => $shown->recent[0]->program === 'STAGE=test'
            && $shown->recent[0]->arguments->isEmpty());
    }

    public function test_a_segment_no_longer_kept_reaches_nobody(): void
    {
        $this->actor();

        Event::fake([ChatAgentActivityShown::class]);

        $this->dispatch(new RecordShellSegmentSignalCommand('01JSEGMENTZZZZZZZZZZZZZZZZ', RecordShellSegmentSignalData::from([
            'signal' => ShellSegmentSignal::Started,
            'at' => 1.0,
        ])));

        Event::assertNotDispatched(ChatAgentActivityShown::class);
    }

    /**
     * An agent in a chat with a signed-in user, who sees what it does; gives back the agent's id.
     */
    private function agentInChat(): string
    {
        $agent = $this->newActor();

        $members = [
            $this->actor(),
            $agent,
        ];

        $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), $members);

        return $agent->getKey();
    }
}
