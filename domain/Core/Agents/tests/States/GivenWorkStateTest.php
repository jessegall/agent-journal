<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\States\Contracts\StateBuilder;
use App\Mcp\JournalServer;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Agents\Overview\AssignedWorkSection;
use Domain\Core\Agents\States\GivenWorkState;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Mcp\Tools\CreateMessageTool;
use Illuminate\Support\Facades\Queue;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(GivenWorkState::class)]
final class GivenWorkStateTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);
    }

    public function test_the_overview_holds_the_work_of_the_child(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $brief = self::briefPrompt($inboxId, $briefId);

        $this->openRun($child, $inboxId);

        $this->assertStringContainsString($brief, $this->workOf($child));
    }

    public function test_the_overview_reads_the_messages_of_several_assignments_together(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $frames = $this->app->make(KnownFrameReader::class);
        $first = $frames->statesLike($child, GivenWorkState::class);
        $single = $this->queriesOn('messages', fn () => $this->workOf($child));

        $other = $this->openInbox('Tests', [$parent, $child]);
        $opening = $this->asActor($parent, fn (): string => $this->write($other->id, 'Read the tests.'));
        $latest = $this->asActor($parent, fn (): string => $this->write($other->id, 'Start with the command tests.'));
        $builder = $this->app->make(StateBuilder::class);
        $second = $builder->build(GivenWorkState::class, [
            'inboxId' => $other->id,
            'parentActorId' => $parent->actorId(),
            'briefId' => $opening,
            'owedMessageId' => $latest,
        ], $child->actorId());

        $reader = $this->createStub(KnownFrameReader::class);
        $reader->method('statesLike')->willReturn([$second, ...$first]);
        $this->app->instance(KnownFrameReader::class, $reader);

        $section = $this->app->make(AssignedWorkSection::class);
        $expected = [
            self::briefPrompt($other->id, $latest)."\n",
            'Read the tests.',
            'Start with the command tests.',
            self::briefPrompt($inboxId, $briefId)."\n",
            'Read the routes.',
        ];
        $many = $this->queriesOn('messages', fn () => $this->assertSame($expected, $section->linesFor($child)));

        $this->assertCount(1, $single);
        $this->assertCount(count($single), $many);
    }

    public function test_a_child_that_stops_without_a_report_is_told_to_report_first(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);
        $this->readBrief($child, $inboxId, $briefId);

        $stop = $this->stopOf($child, '');

        $report = __('agents.prompts.report_before_stop', ['inbox' => $inboxId, 'message' => $briefId]);

        $this->assertSame(HookDecision::Deny, $stop->decision);
        $this->assertSame($report, $stop->reason->getOrElse(''));
    }

    public function test_a_child_whose_closing_words_are_its_report_may_stop(): void
    {
        [, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->openRun($child, $inboxId);
        $this->readBrief($child, $inboxId, $briefId);

        $report = __('agents.prompts.report_before_stop', ['inbox' => $inboxId, 'message' => $briefId]);

        $this->assertNotSame($report, $this->stopOf($child, 'The routes are read.')->reason->getOrElse(''));
    }

    /**
     * @param  class-string<Driver>  $driver
     */
    #[TestWith([StreamJsonDriver::class])]
    #[TestWith([AppServerDriver::class])]
    public function test_a_children_tool_report_allows_it_to_stop_and_reaches_the_parent(string $driver): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $token = DriverRun::hashOf('child-run');
        $run = $this->dispatch(new CreateDriverRunCommand($child->actorId(), $inboxId, $token, $driver));
        $this->readBrief($child, $inboxId, $briefId);

        $name = new Some('mcp__journal__messages_create');
        $request = new HookCall('PreToolUse', ['tool_use_id' => 'report'], ToolType::Journal, toolName: $name);
        $this->dispatch(new RecordHookCallCommand($run->id, $request, HookResponse::neutral()));

        $this->asActor($child, function () use ($run, $inboxId): void {
            $this->app->make(CurrentRun::class)->enter($run);

            JournalServer::tool(CreateMessageTool::class, [
                'to' => $inboxId,
                'body' => 'The routes passed.',
            ])->assertHasNoErrors();
        });

        $this->assertNotSame(HookDecision::Deny, $this->stopOf($child, '')->decision);
        $this->assertTrue(DriverRun::query()->findOrFail($run->id)->turn()->hasJustAnswered());
        $this->assertDatabaseHas('messages', [
            'inbox_id' => $inboxId,
            'replies_to_message_id' => $briefId,
            'body' => 'The routes passed.',
        ]);

        $this->openRun($parent, '7');

        $first = $this->toolRequestOf($parent)->context->getOrElse('');
        $next = $this->toolRequestOf($parent)->context->getOrElse('');

        $this->assertStringContainsString('The routes passed.', $first);
        $this->assertStringNotContainsString('The routes passed.', $next);
    }

    public function test_a_question_of_the_child_wakes_its_parent_the_answer_the_child_and_the_result_the_parent(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $workId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Write about my animal.'));
        $question = $this->asActor($child, fn (): MessageContract => $this->ask($inboxId, $workId));
        $answer = $this->asActor($parent, fn (): MessageContract => $this->ask($inboxId, $question->id));

        $result = $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $answer->id));

        foreach ([[$parent, $question], [$child, $answer], [$parent, $result]] as [$reader, $message]) {
            Queue::assertPushed(
                ReplyToMessage::class,
                static fn (ReplyToMessage $reply): bool => $reply->actorId === $reader->actorId()
                    && $reply->messageId === $message->id,
            );
        }
    }

    public function test_more_work_in_answer_to_a_report_wakes_the_child_and_a_plain_answer_does_not(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $workId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Write about my animal.'));
        $report = $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $workId));

        $thanks = $this->asActor($parent, fn (): MessageContract => $this->reply($inboxId, $report->id));
        $moreWork = $this->asActor($parent, fn (): MessageContract => $this->ask($inboxId, $report->id));

        $startedIds = Queue::pushed(ReplyToMessage::class)
            ->filter(static fn (ReplyToMessage $reply): bool => $reply->actorId === $child->actorId())
            ->map(static fn (ReplyToMessage $reply): string => $reply->messageId);

        $this->assertContains($moreWork->id, $startedIds);
        $this->assertNotContains($thanks->id, $startedIds);
    }

    public function test_a_reply_to_the_newest_message_ends_the_assignment_and_starts_a_turn_of_the_parent(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $followUpId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the tests.'));

        $followUp = self::briefPrompt($inboxId, $followUpId);

        $this->openRun($child, $inboxId);

        $this->assertStringContainsString($followUp, $this->workOf($child));

        $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $followUpId));

        $this->assertStringNotContainsString($followUp, $this->workOf($child));

        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $reply): bool => $reply->actorId === $parent->actorId(),
        );
    }

    public function test_a_reply_to_an_older_message_keeps_the_assignment_open(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $followUpId = $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the tests.'));

        $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $briefId));

        $this->openRun($child, $inboxId);

        $needle = self::briefPrompt($inboxId, $followUpId);

        $haystack = $this->workOf($child);

        $this->assertStringContainsString($needle, $haystack);
    }

    public function test_the_parent_deleting_its_brief_withdraws_the_work(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();

        $this->asActor($parent, fn (): mixed => $this->dispatch(new DeleteMessageCommand($inboxId, $briefId)));

        $this->openRun($child, $inboxId);

        $needle = self::briefPrompt($inboxId, $briefId);

        $haystack = $this->workOf($child);

        $this->assertStringNotContainsString($needle, $haystack);
    }

    public function test_deleting_the_parent_ends_the_work(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $agents = $this->domain(AgentsApi::class);
        $agentId = $agents->findMany(AgentFilters::forActors($parent->actorId()))->sole()->id;

        $this->dispatch(
            new DeleteAgentCommand(
                $agentId,
                DeleteAgentData::new(),
            ),
        );

        $this->openRun($child, $inboxId);

        $needle = self::briefPrompt($inboxId, $briefId);

        $haystack = $this->workOf($child);

        $this->assertStringNotContainsString($needle, $haystack);
    }

    public function test_a_reaction_of_the_parent_starts_a_turn_only_on_a_message_that_asked_for_an_answer(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $inboxes = $this->domain(InboxesApi::class);

        $report = $this->asActor($child, fn (): MessageContract => $this->reply($inboxId, $briefId));
        $question = $this->asActor($child, fn (): MessageContract => $this->ask($inboxId, $briefId));

        Queue::fake([DeliverNotice::class]);

        $this->asActor($parent, fn () => $inboxes->addReaction($inboxId, $report->id, Reaction::ThumbsUp));

        Queue::assertNotPushed(DeliverNotice::class);

        $this->asActor($parent, fn () => $inboxes->addReaction($inboxId, $question->id, Reaction::ThumbsUp));

        Queue::assertPushedTimes(DeliverNotice::class, 1);
    }

    public function test_a_child_of_a_deleted_parent_owes_no_answers(): void
    {
        [$parent, $child, $inboxId, $briefId] = $this->assignedFamily();
        $agents = $this->domain(AgentsApi::class);
        $triggers = $this->app->make(ReplyTriggerResolver::class);

        $this->assertTrue($triggers->isTriggeredBy($parent->actorId(), $inboxId, $child->actorId()));
        $this->assertSame([$briefId], array_column($triggers->triggersFor($child), 'id'));

        $agentId = $agents->findMany(AgentFilters::forActors($parent->actorId()))->sole()->id;

        $this->dispatch(
            new DeleteAgentCommand(
                $agentId,
                DeleteAgentData::new(),
            ),
        );

        $this->assertFalse($triggers->isTriggeredBy($parent->actorId(), $inboxId, $child->actorId()));
        $this->assertSame([], $triggers->triggersFor($child));

        $this->asActor($parent, fn (): string => $this->write($inboxId, 'Also read the pages.'));
        $this->asActor($child, fn (): string => $this->write($inboxId, 'Done.'));

        $this->assertSame([], $triggers->triggersFor($child));

        $this->assertDatabaseMissing('actor_frames', [
            'type' => 'agents.work_reports',
            'actor_id' => $parent->actorId(),
        ]);
    }

    /**
     * Records the delivery of the assignment brief to the child.
     */
    private function readBrief(Actor $child, string $inboxId, string $briefId): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $brief = $inboxes->findMessageById($briefId)->get();
        $this->asActor($child, fn () => $inboxes->read([$inboxId], [$briefId => $brief->version]));
    }

    /**
     * The answer to the actor's driver asking to stop with the closing words.
     */
    private function stopOf(Actor $actor, string $words): HookResponse
    {
        $call = new HookCall('Stop', ['last_assistant_message' => $words], ToolType::Other);

        return $this->asActor(
            $actor,
            fn (): HookResponse => $this->dispatch(new ListenHookCommand($actor->actorId(), $call)),
        );
    }

    /**
     * Writes the signed-in agent's answer to the message on purpose.
     */
    private function reply(string $inboxId, string $messageId): MessageContract
    {
        $data = CreateMessageData::new('Done.');

        return $this->dispatch(new CreateMessageCommand($inboxId, $data, repliesToMessageId: Some::create($messageId)));
    }

    /**
     * Replies to the message and asks for an answer, so the reply wakes the one it answers.
     */
    private function ask(string $inboxId, string $messageId): MessageContract
    {
        $data = CreateMessageData::validateAndCreate(['body' => 'Which animal?', 'requestsAnswer' => true]);

        return $this->dispatch(new CreateMessageCommand($inboxId, $data, repliesToMessageId: Some::create($messageId)));
    }

    /**
     * The work of the child agent as its overview holds it; empty when it has none left.
     */
    private function workOf(Actor $child): string
    {
        return implode("\n", $this->app->make(AssignedWorkSection::class)->linesFor($child));
    }

    /**
     * Where the child agent reads its work, whose newest part is the message.
     */
    private static function briefPrompt(string $inboxId, string $messageId): string
    {
        return __('agents.overview.assigned_work_line', [
            'inbox' => $inboxId,
            'message' => $messageId,
        ]);
    }
}
