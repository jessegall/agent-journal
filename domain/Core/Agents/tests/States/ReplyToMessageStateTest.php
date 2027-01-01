<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Domains\Ids;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\Some;
use Domain\Core\Agents\Resources\AgentResource;
use App\Engine\Options\Option;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Events\DriverRunStopRequested;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\States\ReplyToMessageState;
use Domain\Core\Agents\Tests\Support\OwesReplies;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Dto\MessageCopy;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ReplyToMessageState::class)]
final class ReplyToMessageStateTest extends EngineTestCase
{
    use OwesReplies, SeedsAssignments {
        OwesReplies::write insteadof SeedsAssignments;
        SeedsAssignments::write as writeIn;
    }
    use SeedsInbox;

    public function test_a_stop_ends_the_debt_its_turn_began_with_and_the_next_turn_hears_of_the_stop(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $stopped = $this->write();
        $this->startTurn();
        $later = $this->write();

        $this->dispatch(new StopDriverRunCommand($this->openRunId()));

        $unread = MessageFilters::inInbox($this->inboxId)->unreadBy($this->agent);

        $this->assertSame(1, $this->owedCountOf($this->agent));
        $this->assertSame([$later], $this->inboxes()->findMessages($unread, new Ids()));
        $this->assertNotSame($stopped, $later);

        $this->dispatch(new EndDriverRunCommand($this->openRunId()));
        $this->startTurn();

        $told = $this->listen(HookType::PromptSubmitted, ToolType::Other)->context->getOrElse('');

        $this->assertStringContainsString(__('agents.prompts.work_stopped'), $told);
        $this->assertStringNotContainsString(
            __('agents.prompts.work_stopped'),
            $this->listen(HookType::PromptSubmitted, ToolType::Other)->context->getOrElse(''),
        );
    }

    public function test_a_stop_ends_the_debt_of_its_turn_also_when_the_run_is_over_first(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $this->write();
        $this->startTurn();
        $later = $this->write();

        // The driver is gone and its run ended before the states of the agent get the event.
        Event::listen(DriverRunStopRequested::class, function (DriverRunStopRequested $event): void {
            $this->dispatch(new EndDriverRunCommand($event->runId));
        });

        $this->dispatch(new StopDriverRunCommand($this->openRunId()));

        $unread = MessageFilters::inInbox($this->inboxId)->unreadBy($this->agent);
        $stopping = ActorFrame::query()->forActor($this->agent->actorId())->forTypes(['agents.stop_turn']);

        $this->assertSame(1, $this->owedCountOf($this->agent));
        $this->assertSame([$later], $this->inboxes()->findMessages($unread, new Ids()));
        $this->assertFalse($stopping->exists());
    }

    public function test_each_message_a_user_writes_is_an_answer_the_agent_owes(): void
    {
        $this->write();
        $this->write();

        $this->assertSame(2, $this->owedCountOf($this->agent));
    }

    public function test_each_agent_in_the_inbox_owes_its_own_answer(): void
    {
        $second = $this->agentActor();

        $this->dispatch(new AddInboxMemberCommand($this->inboxId, $second->actorId()));

        $this->write();

        $this->assertSame([1, 1], [$this->owedCountOf($this->agent), $this->owedCountOf($second)]);
    }

    public function test_a_reaction_of_the_agent_ends_the_answer_it_owed(): void
    {
        $messageId = $this->write();

        $this->asActor(
            $this->agent,
            fn (): mixed => $this->inboxes()->addReaction($this->inboxId, $messageId, Reaction::ThumbsUp),
        );

        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_deleted_message_is_owed_no_answer(): void
    {
        $messageId = $this->write();

        $this->dispatch(new DeleteMessageCommand($this->inboxId, $messageId));

        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_an_agent_that_left_the_inbox_owes_no_answer_there(): void
    {
        $this->write();

        $this->dispatch(new RemoveInboxMemberCommand($this->inboxId, $this->agent->actorId()));

        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_message_that_starts_a_turn_is_answered_by_the_end_of_it(): void
    {
        $messageId = $this->write();

        $this->startTurn();
        $this->asActor(
            $this->agent,
            fn () => $this->dispatch(new ReadMessagesCommand([$this->inboxId], [$messageId => 1])),
        );

        $this->assertNotContains(HookDecision::Deny, $this->decisionsOfToolUses($this->limit() + 2));
    }

    public function test_a_message_of_another_agent_holds_no_tools(): void
    {
        $other = $this->agentActor();

        $this->dispatch(new AddInboxMemberCommand($this->inboxId, $other->actorId()));
        $this->startTurn();
        $this->asActor($other, fn (): mixed => $this->inboxes()->send($this->inboxId, 'Which one?'));
        $this->listen(HookType::ToolFinished, ToolType::Shell);

        $this->assertNotContains(HookDecision::Deny, $this->decisionsOfToolUses($this->limit() + 1));
    }

    public function test_an_agents_message_taken_in_a_turn_elsewhere_is_owed_until_that_turn_ends(): void
    {
        $messageId = $this->writeAsAgent();

        $this->startTurnElsewhere();

        $this->read($messageId);
        $this->listen(HookType::ToolFinished, ToolType::Shell);

        $this->assertSame(1, $this->owedCountOf($this->agent));

        $this->listen(HookType::StopRequested, ToolType::Other);

        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_an_answer_an_agent_asked_for_is_refused_three_times_and_stays_owed(): void
    {
        $messageId = $this->requestAsAgent();

        $this->startTurnElsewhere();
        $this->read($messageId);

        $refused = array_map(
            fn (): HookResponse => $this->listen(HookType::StopRequested, ToolType::Other),
            range(1, 3),
        );
        $passed = $this->listen(HookType::StopRequested, ToolType::Other);

        foreach ($refused as $response) {
            $this->assertSame(HookDecision::Deny, $response->decision);
            $this->assertStringContainsString($messageId, $response->reason->get());
        }

        $this->assertNotSame(HookDecision::Deny, $passed->decision);
        $this->assertSame(1, $this->owedCountOf($this->agent));
        Queue::assertPushed(StartWithNotice::class, static fn (StartWithNotice $job): bool => str_contains(
            $job->source,
            $messageId,
        ));
    }

    public function test_an_answer_an_agent_of_another_family_asked_for_is_refused_once_and_never_counted(): void
    {
        $messageId = $this->requestAsAgent(new Some($this->agentOn($this->codexAccount('Stranger'))));

        $this->startTurnElsewhere();
        $this->read($messageId);

        $context = $this->listen(HookType::ToolRequested, ToolType::Shell)->context->getOrElse('');
        $refused = $this->listen(HookType::StopRequested, ToolType::Other);
        $passed = $this->listen(HookType::StopRequested, ToolType::Other);

        $this->assertStringNotContainsString($messageId, $context);
        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertStringContainsString($messageId, $refused->reason->getOrElse(''));
        $this->assertNotSame(HookDecision::Deny, $passed->decision);
        $this->assertSame(0, $this->owedCountOf($this->agent));
        Queue::assertPushed(StartWithNotice::class, static fn (StartWithNotice $job): bool => str_contains(
            $job->source,
            $messageId,
        ));

        $this->startTurnElsewhere();

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
    }

    public function test_an_answer_an_agent_asked_for_is_owed_no_more_once_it_was_given_or_reacted_to(): void
    {
        $this->startTurnElsewhere();

        $repliedId = $this->requestAsAgent();
        $this->read($repliedId);
        $this->answer($repliedId);

        $reactedId = $this->requestAsAgent();
        $this->read($reactedId);
        $this->asActor(
            $this->agent,
            fn (): mixed => $this->inboxes()->addReaction($this->inboxId, $reactedId, Reaction::ThumbsUp),
        );

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_an_answer_an_agent_asked_for_stays_owed_over_a_prompt_that_came_between(): void
    {
        $messageId = $this->requestAsAgent();

        $this->startTurnElsewhere();
        $this->read($messageId);
        $this->listen(HookType::PromptSubmitted, ToolType::Other, ['prompt' => 'Go on.']);

        $this->assertSame(1, $this->owedCountOf($this->agent));
        $this->assertSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
    }

    public function test_a_debt_to_an_agent_ends_at_the_next_prompt_when_nobody_told_of_the_end_of_its_turn(): void
    {
        $userMessageId = $this->write();
        $messageId = $this->writeAsAgent();

        $this->startTurnElsewhere();
        $this->read($userMessageId);
        $this->read($messageId);

        $this->assertSame(2, $this->owedCountOf($this->agent));

        $this->listen(HookType::PromptSubmitted, ToolType::Other, ['prompt' => 'Go on.']);

        $this->assertSame(1, $this->owedCountOf($this->agent));

        $newMessageId = $this->writeAs($this->agentOn($this->codexAccount('Later')));
        $prompt = "[inbox={$this->inboxId}, message={$newMessageId}, from=Ada]";

        $this->read($newMessageId);
        $this->listen(HookType::PromptSubmitted, ToolType::Other, ['prompt' => $prompt]);

        $this->assertSame(2, $this->owedCountOf($this->agent));
    }

    public function test_a_users_message_taken_in_a_turn_elsewhere_refuses_every_stop_until_it_is_answered(): void
    {
        $messageId = $this->write();

        $this->startTurnElsewhere();
        $this->read($messageId);

        $refused = $this->listen(HookType::StopRequested, ToolType::Other);
        $refusedAgain = $this->listen(HookType::StopRequested, ToolType::Other);

        $this->assertSame([HookDecision::Deny, HookDecision::Deny], [$refused->decision, $refusedAgain->decision]);
        $this->assertStringContainsString($messageId, $refused->reason->get());
        $this->assertStringContainsString($this->inboxId, $refused->reason->get());
        $this->assertSame(1, $this->owedCountOf($this->agent));

        $this->answer($messageId);

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_reaction_or_a_delete_ends_the_debt_of_a_users_message_taken_elsewhere(): void
    {
        $reactedId = $this->write();

        $this->startTurnElsewhere();
        $this->read($reactedId);

        $this->asActor(
            $this->agent,
            fn (): mixed => $this->inboxes()->addReaction($this->inboxId, $reactedId, Reaction::ThumbsUp),
        );

        $deletedId = $this->write();

        $this->read($deletedId);
        $this->dispatch(new DeleteMessageCommand($this->inboxId, $deletedId));

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_closing_words_with_a_reply_command_to_a_users_message_elsewhere_let_the_agent_stop(): void
    {
        $messageId = $this->write();

        $this->startTurnElsewhere();
        $this->read($messageId);

        $words = "![reply:inbox={$this->inboxId},message={$messageId}] The blue one.";
        $stopped = $this->listen(HookType::StopRequested, ToolType::Other, ['last_assistant_message' => $words]);

        $this->assertNotSame(HookDecision::Deny, $stopped->decision);
        $this->assertSame(1, $this->owedCountOf($this->agent));
    }

    public function test_a_later_message_of_an_agent_does_not_take_over_the_telling_of_a_users_message(): void
    {
        $messageId = $this->write();

        $this->startTurnElsewhere();
        $this->read($messageId);
        $this->writeAsAgent();

        $refused = $this->listen(HookType::StopRequested, ToolType::Other);

        $this->assertStringContainsString($messageId, $refused->reason->getOrElse(''));
    }

    public function test_a_users_message_that_started_the_turn_is_left_for_its_closing_words(): void
    {
        $messageId = $this->write();

        $this->startTurn();
        $this->read($messageId);

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other, ['last_assistant_message' => 'The first one.'])->decision);
        $this->assertSame(1, $this->owedCountOf($this->agent));
    }

    public function test_closing_with_only_that_there_is_nothing_to_add_is_refused_three_times_while_an_answer_is_owed(): void
    {
        $messageId = $this->write();

        $this->startTurn();
        $this->read($messageId);

        $nothing = ['last_assistant_message' => TurnReply::NOTHING_NEW];
        $decisions = array_map(
            fn (): HookDecision => $this->listen(HookType::StopRequested, ToolType::Other, $nothing)->decision,
            range(1, 4),
        );

        $this->assertSame([0, 1, 2], array_keys($decisions, HookDecision::Deny, true));
        $this->assertSame(1, $this->owedCountOf($this->agent));
    }

    public function test_a_users_message_that_started_a_terminal_turn_elsewhere_is_left_for_its_closing_words(): void
    {
        $startedId = $this->write();
        $prompt = JournalPrompt::of("[inbox={$this->inboxId}, message={$startedId}, from=Ada]\n\nWhich one?");

        $this->startTurnElsewhere(DriverRunType::Terminal);
        $this->receivePrompt($prompt);
        $this->read($startedId);

        $words = ['last_assistant_message' => 'The blue one.'];
        $silent = $this->listen(HookType::StopRequested, ToolType::Other);
        $allowed = $this->listen(HookType::StopRequested, ToolType::Other, $words);

        $this->assertSame(HookDecision::Deny, $silent->decision);
        $this->assertNotSame(HookDecision::Deny, $allowed->decision);

        $secondId = $this->write();

        $this->read($secondId);

        $refused = $this->listen(HookType::StopRequested, ToolType::Other, $words);

        $this->assertStringContainsString($secondId, $refused->reason->getOrElse(''));
    }

    public function test_a_message_answered_by_the_words_of_a_refused_stop_takes_no_second_answer(): void
    {
        $messageId = $this->write();

        $this->startTurn();
        $this->read($messageId);

        $elsewhere = $this->openInbox('Elsewhere', [$this->actor(), $this->agent])->id;
        $otherId = $this->inboxes()->send($elsewhere, 'And here?')->id;
        $read = new ReadMessagesCommand([$elsewhere], [$otherId => 1]);

        $this->asActor($this->agent, fn (): mixed => $this->dispatch($read));

        $before = $this->sending($messageId);
        $stop = $this->listen(HookType::StopRequested, ToolType::Other, ['last_assistant_message' => 'The blue one.']);

        $this->assertSame(HookDecision::Deny, $stop->decision);
        $this->assertNotSame(HookDecision::Deny, $before->decision);
        $this->assertSame(HookDecision::Deny, $this->sending($messageId)->decision);

        $newerId = $this->write();

        $this->read($newerId);

        $this->assertNotSame(HookDecision::Deny, $this->sending($newerId)->decision);
    }

    /**
     * What the agent's driver is answered when the agent sends a reply to the message.
     */
    private function sending(string $messageId): HookResponse
    {
        $tool = 'mcp__journal__messages_create';
        $payload = ['tool_name' => $tool, 'tool_input' => ['repliesToMessage' => $messageId]];
        $type = HookType::ToolRequested;
        $call = new HookCall($type->value, $payload, ToolType::Journal, toolName: new Some($tool));

        return $this->asActor(
            $this->agent,
            fn (): mixed => $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call)),
        );
    }

    public function test_a_message_that_comes_in_during_a_turn_the_driver_started_is_left_for_its_closing_words(): void
    {
        $this->agent = $this->dispatch(new CreateAgentCommand(
            $this->heldAccount(new ClaudeAccountProvider(), 'Claude'),
            CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low'),
        ));

        $members = [$this->current()->actor(), $this->agent];

        $this->inboxId = $this->openInbox('Talk', $members)->id;

        $this->startTurnElsewhere(DriverRunType::Terminal);
        $this->receivePrompt('<task-notification>done</task-notification>');
        $this->read($this->write());

        $words = ['last_assistant_message' => 'The blue one.'];
        $response = $this->listen(HookType::StopRequested, ToolType::Other, $words);

        $this->assertNotSame(HookDecision::Deny, $response->decision);
    }

    public function test_a_message_of_a_deleted_agent_refuses_no_stop_and_one_of_a_user_still_does(): void
    {
        $writer = $this->agentOn($this->codexAccount('Agent'));
        $agentMessageId = $this->writeAs($writer);

        $this->startTurnElsewhere();
        $this->read($agentMessageId);
        $this->dispatch(new DeleteAgentCommand($writer->id, new DeleteAgentData()));

        $this->assertSame(1, $this->owedCountOf($this->agent));
        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
        $this->assertSame(0, $this->owedCountOf($this->agent));

        $userMessageId = $this->write();

        $this->read($userMessageId);

        $refused = $this->listen(HookType::StopRequested, ToolType::Other);

        $this->assertStringContainsString($userMessageId, $refused->reason->getOrElse(''));
    }

    public function test_a_message_the_agent_has_not_taken_is_still_owed_after_its_turn(): void
    {
        $this->write();
        $this->listen(HookType::StopRequested, ToolType::Other);

        $this->assertSame(1, $this->owedCountOf($this->agent));
    }

    #[WritesRecords('a reading that was never noted, as when the worker was lost')]
    public function test_an_answer_to_a_later_message_covers_one_whose_reading_was_never_noted(): void
    {
        $first = $this->write();
        $second = $this->write();

        $this->read($first);
        ActorFrame::query()
            ->forActor($this->agent->actorId())
            ->forTypes(['agents.reply_to_message'])
            ->update(['data->isTaken' => false]);

        $this->read($second);
        $this->answer($second);
        $this->listen(HookType::ToolFinished, ToolType::Shell);

        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    #[WritesRecords('a debt that is not noted yet, as when the reading comes first')]
    public function test_a_message_read_before_its_debt_was_noted_counts_as_taken(): void
    {
        $messageId = $this->write();

        ActorFrame::query()->forActor($this->agent->actorId())->forTypes(['agents.reply_to_message'])->delete();
        $this->read($messageId);

        $values = ['inboxId' => $this->inboxId, 'messageId' => $messageId];
        $state = $this->app->make(StateBuilder::class)
            ->build(ReplyToMessageState::class, $values, $this->agent->actorId());

        $state->onEnter();

        $this->assertFalse($state->awaitsTurnIn($this->inboxId));
    }

    /**
     * Writes a message as another agent of the inbox, which asks for an answer; gives back its id.
     */
    private function requestAsAgent(Option $asker = new None()): string
    {
        $writer = $asker->getOrCall(fn (): AgentResource => $this->childOf($this->agent));

        $this->dispatch(new AddInboxMemberCommand($this->inboxId, $writer->actorId()));

        $copy = new Some(new MessageCopy(requestsAnswer: true));

        return $this->asActor(
            $writer,
            fn (): string => $this->inboxes()->send($this->inboxId, 'Which one?', copy: $copy)->id,
        );
    }

    /**
     * The id of the run the agent has open.
     */
    private function openRunId(): string
    {
        return DriverRun::query()->forActors([$this->agent->actorId()])->notEnded()->sole()->id;
    }
}
