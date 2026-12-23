<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Shell\Commands\RecordShellSegments\RecordShellSegmentsCommand;
use App\Engine\Shell\Commands\RecordShellSegmentSignal\RecordShellSegmentSignalCommand;
use App\Engine\Shell\Data\RecordShellSegmentSignalData;
use App\Engine\Shell\Enums\ShellSegmentSignal;
use App\Engine\Shell\Wrapping\Data\WrappedSegmentData;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Listeners\LogAgentShellSegment;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Event;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(LogAgentShellSegment::class)]
final class LogAgentShellSegmentTest extends EngineTestCase
{
    use SeedsToolCalls;

    /**
     * The segment.
     */
    private const string SEGMENT = '01JSEGMENTAAAAAAAAAAAAAAAA';

    /**
     * The secret.
     */
    private const string SECRET = 'sk-secret-9930-never-shown';

    private Actor $owner;

    private Actor $agent;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->actor();
        $this->agent = $this->newActor();

        $members = [$this->owner, $this->agent];

        $this->chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: $members)->id;
    }

    public function test_a_started_command_shows_its_program_with_its_arguments_on_one_line(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->startCommand($runId, "/opt/bin/frobnicate --all\n  notes.md");

        $shown = $this->recentOf($runId)[0];

        $this->assertSame(['frobnicate', '--all notes.md'], [$shown->title, $shown->subject->get()]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function sensitiveCommands(): array
    {
        return [
            'a password' => ['git config --password=hunter2'],
            'a variable' => ['API_KEY=hunter2 git push'],
            'a header' => ['git push -H "Authorization: hunter2"'],
            'a login in an address' => ['git push https://me:hunter2@example.com'],
        ];
    }

    #[DataProvider('sensitiveCommands')]
    public function test_a_command_with_a_password_or_a_token_shows_none_of_its_arguments(string $command): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->startCommand($runId, $command);

        $this->assertTrue($this->recentOf($runId)[0]->subject->isEmpty());
    }

    public function test_a_started_command_with_a_key_shows_its_command_and_none_of_its_arguments(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->startCommand($runId, 'git push https://'.self::SECRET.'@example.com');

        $shown = $this->recentOf($runId)[0];

        $this->assertSame(['git', true], [$shown->title, $shown->subject->isEmpty()]);
        $this->assertStringNotContainsString(self::SECRET, json_encode($this->recentOf($runId), JSON_THROW_ON_ERROR));
    }

    public function test_an_unknown_command_with_a_key_shows_a_plain_word(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->startCommand($runId, '/opt/'.self::SECRET.'/run --token '.self::SECRET);

        $this->assertSame(__('chat.mark_preview_filter.command'), $this->recentOf($runId)[0]->title);
    }

    public function test_the_chat_s_members_are_sent_its_latest_activities(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        Event::fake([ChatAgentActivityShown::class]);

        $this->startCommand($runId, 'npm test --filter='.self::SECRET);

        Event::assertDispatched(ChatAgentActivityShown::class, fn (
            ChatAgentActivityShown $shown,
        ) => $shown->userId === $this->owner->actorId()
            && $shown->broadcastWith()['inboxId'] === $this->chatId
            && count($shown->broadcastWith()['activities']) === 1);
    }

    public function test_a_command_of_a_native_subagent_does_not_show_as_one_of_the_agent(): void
    {
        $runId = $this->startChatRun($this->agent, $this->chatId);

        $this->startCommand($runId, 'npm ci', isOfSubagent: true);

        $this->assertSame([], $this->recentOf($runId));
    }

    public function test_a_segment_of_no_known_call_reaches_nobody(): void
    {
        Event::fake([ChatAgentActivityShown::class]);

        $segments = [WrappedSegmentData::from([
            'id' => self::SEGMENT,
            'text' => 'ls',
        ])];

        $this->dispatch(
            new RecordShellSegmentsCommand($this->agent->actorId(), 'toolu_unknown', 'ls', 'ls', $segments),
        );

        $this->dispatch(
            new RecordShellSegmentSignalCommand(
                self::SEGMENT,
                RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, 1.0),
            ),
        );

        Event::assertNotDispatched(ChatAgentActivityShown::class);
    }

    /**
     * Runs the command through the run's shell tool and starts its one segment.
     */
    private function startCommand(string $runId, string $command, bool $isOfSubagent = false): void
    {
        $call = new HookCall(
            'PreToolUse',
            $isOfSubagent ? ['agent_id' => 'a63b'] : [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: new Some(ShellCall::requested('toolu_1', $command)),
            toolSummary: None::create(),
        );

        $request = $this->dispatch(new RecordHookCallCommand($runId, $call, HookResponse::neutral()));

        $segments = [WrappedSegmentData::from([
            'id' => self::SEGMENT,
            'text' => $command,
        ])];

        $this->dispatch(
            new RecordShellSegmentsCommand(
                $this->agent->actorId(),
                $request->id,
                $command,
                $command,
                $segments,
                $isOfSubagent,
            ),
        );

        $this->dispatch(
            new RecordShellSegmentSignalCommand(
                self::SEGMENT,
                RecordShellSegmentSignalData::new(ShellSegmentSignal::Started, 1.0),
            ),
        );
    }

    /**
     * What the chat shows of the run.
     *
     * @param  string  $runId
     * @return list<ChatAgentActivityData>
     */
    private function recentOf(string $runId): array
    {
        $origin = new RunOrigin($runId, $this->agent->actorId(), InboxSubject::of($this->chatId));

        return $this->app->make(AgentActivityFeed::class)->recentOf($origin);
    }
}
