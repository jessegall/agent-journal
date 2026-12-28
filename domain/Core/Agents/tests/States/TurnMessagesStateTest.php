<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Dto\HookEvent;
use App\Engine\Sessions\HookEventLog;
use App\Engine\Sessions\HookEventRunner;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\States\TurnMessagesState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\ResolvesMessages;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TurnMessagesState::class)]
final class TurnMessagesStateTest extends EngineTestCase
{
    use ResolvesMessages;
    use SeedsAccounts;
    use SeedsInbox;

    private const string TEXT = 'Use the blue one.';

    private const string SECOND_TEXT = 'Use the red one.';

    private Actor $agent;

    private string $inboxId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();

        $this->agent = $this->agentActor();

        $inbox = $this->openInbox('Talk', [$user, $this->agent]);

        $this->inboxId = $inbox->id;
    }

    public function test_a_message_written_during_the_turn_reaches_the_agent_with_its_next_tool(): void
    {
        $this->startTurnIn($this->inboxId);

        $messageId = $this->write($this->inboxId);
        $filters = MessageFilters::inInbox($this->inboxId)->unreadBy($this->agent);
        $writer = $this->app->make(MessageTextWriter::class);

        $written = $this->asActor($this->agent, fn () => $writer->textsOf($this->inboxId, [$messageId], $this->agent));

        $this->assertArrayHasKey($messageId, $written->versions);
        $this->assertSame([$messageId], $this->inboxes()->findMessages($filters, new MessageHeaders())->keys()->all());

        $first = $this->listen(HookType::ToolFinished);
        $second = $this->listen(HookType::ToolFinished);

        $this->assertStringContainsString(self::TEXT, $first->context->getOrElse(''));
        $this->assertStringNotContainsString(self::TEXT, $second->context->getOrElse(''));

        $this->assertCount(0, $this->inboxes()->findMessages($filters, new MessageHeaders()));
    }

    public function test_a_message_the_background_finds_after_a_tool_is_read_and_given_once(): void
    {
        $this->startTurnIn($this->inboxId);

        $messageId = $this->write($this->inboxId);
        $run = DriverRun::query()->where('actor_id', $this->agent->actorId())->latest('id')->firstOrFail();
        $filters = MessageFilters::inInbox($this->inboxId)->unreadBy($this->agent);

        foreach (['toolu_1', 'toolu_2'] as $toolUseId) {
            $payload = [
                'hook_event_name' => HookType::ToolFinished->value,
                'tool_name' => 'Read',
                'tool_input' => ['file_path' => '/app/a.php'],
                'tool_use_id' => $toolUseId,
            ];

            $event = new HookEvent((string) Str::ulid(), $run->id, $payload, HookResponse::neutral());

            $this->app->make(HookEventLog::class)->add($run->actor_id, $event);

            $this->app->make(CurrentActor::class)->withoutActor(
                fn (): int => $this->app->make(HookEventRunner::class)->run($run->actor_id),
            );
        }

        $lines = ActorFrame::query()->forActor($run->actor_id)->forTypes(['engine.tool_lines'])->sole()->data['lines'];
        $given = array_filter($lines, static fn (string $line): bool => str_contains($line, self::TEXT));

        $this->assertDatabaseHas('message_readers', ['message_id' => $messageId]);
        $this->assertCount(1, $given);
        $this->assertCount(0, $this->inboxes()->findMessages($filters, new MessageHeaders()));

        $stop = $this->listen(HookType::StopRequested);

        $this->assertSame(HookDecision::Deny, $stop->decision);
        $this->assertStringContainsString(self::TEXT, $stop->reason->getOrElse(''));
    }

    public function test_tools_that_finish_together_give_a_message_once(): void
    {
        $this->startTurnIn($this->inboxId);

        $messageId = $this->write($this->inboxId);
        $run = DriverRun::query()->where('actor_id', $this->agent->actorId())->latest('id')->firstOrFail();

        foreach (['toolu_1', 'toolu_2', 'toolu_3'] as $toolUseId) {
            $payload = [
                'hook_event_name' => HookType::ToolFinished->value,
                'tool_name' => 'Read',
                'tool_input' => ['file_path' => '/app/a.php'],
                'tool_use_id' => $toolUseId,
            ];

            $event = new HookEvent((string) Str::ulid(), $run->id, $payload, HookResponse::neutral());

            $this->app->make(HookEventLog::class)->add($run->actor_id, $event);
        }

        $this->app->make(CurrentActor::class)->withoutActor(
            fn (): int => $this->app->make(HookEventRunner::class)->run($run->actor_id),
        );

        $lines = ActorFrame::query()->forActor($run->actor_id)->forTypes(['engine.tool_lines'])->sole()->data['lines'];
        $given = array_filter($lines, static fn (string $line): bool => str_contains($line, self::TEXT));

        $this->assertCount(1, $given);
        $this->assertDatabaseHas('message_readers', ['message_id' => $messageId]);
    }

    public function test_a_message_read_before_it_reached_the_turn_is_not_given_again(): void
    {
        $this->startTurnIn($this->inboxId);

        $events = [];
        Event::listen(static function (MessageCreated $event) use (&$events): void {
            $events[] = $event;
        });

        $this->write($this->inboxId);
        $this->listen(HookType::ToolFinished);

        event($events[0]);

        $this->assertStringNotContainsString(self::TEXT, $this->listen(HookType::ToolFinished)->context->getOrElse(''));
        $this->assertStringNotContainsString(self::TEXT, $this->listen(HookType::StopRequested)->reason->getOrElse(''));
    }

    public function test_a_message_that_came_after_the_last_tool_keeps_the_agent_working(): void
    {
        $this->startTurnIn($this->inboxId);

        $messageId = $this->write($this->inboxId);

        $first = $this->listen(HookType::StopRequested);

        $replyTo = new Some($messageId);
        $this->asActor($this->agent, fn () => $this->inboxes()->send($this->inboxId, 'The blue one.', $replyTo));

        $second = $this->listen(HookType::StopRequested);

        $this->assertSame(HookDecision::Deny, $first->decision);
        $this->assertStringContainsString(self::TEXT, $first->reason->get());
        $this->assertNotSame(HookDecision::Deny, $second->decision);
    }

    public function test_a_message_written_while_no_turn_runs_is_left_for_its_turn(): void
    {
        $this->write($this->inboxId);

        $this->assertStringNotContainsString(self::TEXT, $this->listen(HookType::ToolFinished)->context->getOrElse(''));
    }

    public function test_a_message_deleted_before_it_reached_the_agent_lets_it_stop(): void
    {
        $this->startTurnIn($this->inboxId);

        $messageId = $this->write($this->inboxId);

        $this->dispatch(new DeleteMessageCommand($this->inboxId, $messageId));

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested)->decision);
    }

    public function test_only_the_message_that_is_still_there_reaches_the_agent(): void
    {
        $this->startTurnIn($this->inboxId);

        $messageId = $this->write($this->inboxId);

        $this->write($this->inboxId, self::SECOND_TEXT);

        $this->dispatch(new DeleteMessageCommand($this->inboxId, $messageId));

        $context = $this->listen(HookType::ToolFinished)->context->getOrElse('');

        $this->assertStringContainsString(self::SECOND_TEXT, $context);
        $this->assertStringNotContainsString(self::TEXT, $context);
    }

    public function test_an_agent_removed_from_the_inbox_during_its_turn_is_let_go(): void
    {
        $this->startTurnIn($this->inboxId);

        $this->write($this->inboxId);
        $this->dispatch(new RemoveInboxMemberCommand($this->inboxId, $this->agent->actorId()));

        $response = $this->listen(HookType::StopRequested);

        $this->assertNotSame(HookDecision::Deny, $response->decision);
    }

    /**
     * An agent in an inbox with two messages of a user that wait for it, the jobs that answer them held back.
     *
     * @param  string  $inboxId
     * @return array{Actor, string, list<string>}
     */
    private function startTurnIn(string $inboxId): void
    {
        $this->dispatch(
            new CreateDriverRunCommand(
                $this->agent->actorId(),
                $inboxId,
                DriverRun::hashOf('token'),
                StreamJsonDriver::class,
                workingFolder: None::create(),
            ),
        );
    }

    /**
     * @param  string  $inboxId
     * @param  string  $body
     * @return string
     */
    private function write(string $inboxId, string $body = self::TEXT): string
    {
        return $this->inboxes()->send($inboxId, $body)->id;
    }

    /**
     * @param  HookType  $type
     * @return HookResponse
     */
    private function listen(HookType $type): HookResponse
    {
        $call = new HookCall(
            $type->value,
            [],
            ToolType::Shell,
            toolName: new Some('Bash'),
            shellCall: None::create(),
            toolSummary: None::create(),
        );

        return $this->asActor(
            $this->agent,
            fn () => $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call)),
        );
    }

    /**
     * @return InboxesApi
     */
    private function inboxes(): InboxesApi
    {
        return $this->domain(InboxesApi::class);
    }
}
