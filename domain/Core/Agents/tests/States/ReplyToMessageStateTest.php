<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\JournalPrompt;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\ReceiveHookCall\ReceiveHookCallCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Settings;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\States\ReplyToMessageState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\Reaction;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\StateTest;
use Tests\Support\EngineTestCase;

#[StateTest(ReplyToMessageState::class)]
final class ReplyToMessageStateTest extends EngineTestCase
{
    use SeedsAccounts;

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

        $this->agent = $this->agentActor();

        $this->inboxId = $this->inboxes()->create(label: 'Talk', members: [$this->actor(), $this->agent])->id;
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

    public function test_a_message_during_the_turn_is_answered_within_the_allowed_tool_uses(): void
    {
        $this->startTurn();

        $messageId = $this->write();

        $announced = $this->listen(HookType::ToolFinished, ToolType::Shell)->context->getOrElse('');
        $lines = [];

        foreach (range($this->limit() - 1, 0) as $left) {
            $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Shell)->decision);

            $lines[$left] = $this->listen(HookType::ToolFinished, ToolType::Shell)->context->getOrElse('');
        }

        $this->assertStringContainsString($messageId, $announced);
        $this->assertStringContainsString("within {$this->limit()} tool uses", $announced);
        $this->assertSame([2, 1, 0], array_keys(array_filter($lines)));
        $this->assertStringContainsString('1 tool uses left', $lines[1]);
        $this->assertSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Shell)->decision);
    }

    public function test_reading_and_the_tools_of_the_journal_pass_while_an_answer_is_due(): void
    {
        $this->startTurn();
        $this->write();
        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->decisionsOfToolUses($this->limit());

        $this->assertSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Shell)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Read)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Journal)->decision);
    }

    public function test_only_the_newest_of_several_messages_is_told_of(): void
    {
        $this->startTurn();

        $firstId = $this->write();
        $newestId = $this->write();

        $lines = $this->listen(HookType::ToolFinished, ToolType::Shell)->context->getOrElse('');

        $this->assertStringContainsString("repliesToMessage {$newestId}", $lines);
        $this->assertStringNotContainsString("repliesToMessage {$firstId}", $lines);
    }

    public function test_one_answer_to_the_newest_message_releases_the_tools(): void
    {
        $this->startTurn();
        $this->write();

        $newestId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->decisionsOfToolUses($this->limit());
        $this->answer($newestId);

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Shell)->decision);
        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
    }

    public function test_of_several_messages_only_the_newest_holds_the_stop_and_one_reaction_to_it_covers_them_all(): void
    {
        $this->startTurn();

        $this->write();

        $newestId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);

        $refusal = $this->listen(HookType::StopRequested, ToolType::Other)->reason->getOrElse('');

        $this->assertStringContainsString($newestId, $refusal);

        $this->asActor(
            $this->agent,
            fn (): mixed => $this->inboxes()->addReaction($this->inboxId, $newestId, Reaction::ThumbsUp),
        );

        $this->listen(HookType::ToolFinished, ToolType::Journal);

        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_message_that_an_answer_to_a_later_one_covered_is_named_once(): void
    {
        $this->startTurn();

        $lostId = $this->write();
        $newestId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->answer($newestId);

        $told = $this->listen(HookType::ToolFinished, ToolType::Journal)->context->getOrElse('');
        $after = $this->listen(HookType::ToolFinished, ToolType::Shell)->context->getOrElse('');

        $this->assertStringContainsString($lostId, $told);
        $this->assertStringNotContainsString($newestId, $told);
        $this->assertStringNotContainsString($lostId, $after);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_covered_message_the_agent_opened_itself_is_not_named(): void
    {
        $this->startTurn();

        $openedId = $this->write();
        $newestId = $this->write();

        $this->read($openedId);
        $this->listen(HookType::ToolFinished, ToolType::Journal, ['tool_input' => ['message' => $openedId]]);
        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->answer($newestId);

        $told = $this->listen(HookType::ToolFinished, ToolType::Journal)->context->getOrElse('');

        $this->assertStringNotContainsString($openedId, $told);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_covered_message_that_came_with_the_prompt_is_not_named(): void
    {
        $givenId = $this->write();

        $this->startTurn();
        $this->listen(HookType::PromptSubmitted, ToolType::Other);
        $this->read($givenId);
        $this->listen(HookType::ToolFinished, ToolType::Shell);

        $newestId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->answer($newestId);

        $told = $this->listen(HookType::ToolFinished, ToolType::Journal)->context->getOrElse('');

        $this->assertStringNotContainsString($givenId, $told);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_a_message_that_was_answered_itself_is_not_named_again(): void
    {
        $this->startTurn();

        $firstId = $this->write();
        $newestId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->answer($firstId);
        $this->answer($newestId);

        $told = $this->listen(HookType::ToolFinished, ToolType::Journal)->context->getOrElse('');

        $this->assertStringNotContainsString($firstId, $told);
        $this->assertSame(0, $this->owedCountOf($this->agent));
    }

    public function test_an_answer_to_an_earlier_message_leaves_the_newest_one_owed(): void
    {
        $this->startTurn();

        $firstId = $this->write();

        $this->write();
        $this->listen(HookType::ToolFinished, ToolType::Shell);
        $this->answer($firstId);

        $this->assertSame(1, $this->owedCountOf($this->agent));
    }

    public function test_a_subagent_of_the_agent_gets_no_message_and_is_not_counted_or_held(): void
    {
        $this->startTurn();

        $messageId = $this->write();
        $subagent = ['agent_id' => 'a63b'];

        $toSubagent = $this->listen(HookType::ToolFinished, ToolType::Shell, $subagent);
        $toAgent = $this->listen(HookType::ToolFinished, ToolType::Shell);

        foreach (range(1, $this->limit() + 1) as $use) {
            $ofSubagent = $this->listen(HookType::ToolRequested, ToolType::Shell, $subagent);

            $this->assertNotSame(
                HookDecision::Deny,
                $ofSubagent->decision,
                "Tool use {$use} of the subagent was refused.",
            );
        }

        $this->assertStringNotContainsString($messageId, $toSubagent->context->getOrElse(''));
        $this->assertStringContainsString($messageId, $toAgent->context->getOrElse(''));
        $this->assertNotContains(HookDecision::Deny, $this->decisionsOfToolUses($this->limit()));
        $this->assertSame(HookDecision::Deny, $this->listen(HookType::ToolRequested, ToolType::Shell)->decision);
        $this->assertNotSame(
            HookDecision::Deny,
            $this->listen(HookType::ToolRequested, ToolType::Shell, $subagent)->decision,
        );
    }

    public function test_the_agent_stops_only_after_it_answered(): void
    {
        $this->startTurn();

        $messageId = $this->write();

        $this->listen(HookType::ToolFinished, ToolType::Shell);

        $refused = $this->listen(HookType::StopRequested, ToolType::Other);

        $this->answer($messageId);

        $this->assertSame(HookDecision::Deny, $refused->decision);
        $this->assertStringContainsString($messageId, $refused->reason->get());
        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
    }

    public function test_a_message_that_starts_a_turn_is_answered_by_the_end_of_it(): void
    {
        $messageId = $this->write();

        $this->startTurn();
        $this->asActor(
            $this->agent,
            fn () => $this->dispatch(new ReadMessagesCommand([$this->inboxId], [$messageId => 1])),
        );

        $this->assertNotContains(HookDecision::Deny, $this->decisionsOfToolUses($this->limit() + 1));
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

        $this->assertNotSame(HookDecision::Deny, $this->listen(HookType::StopRequested, ToolType::Other)->decision);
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

    public function test_a_message_that_comes_in_during_a_turn_the_driver_started_is_left_for_its_closing_words(): void
    {
        $this->agent = $this->dispatch(new CreateAgentCommand(
            $this->heldAccount(new ClaudeAccountProvider(), 'Claude'),
            CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low'),
        ));

        $members = [$this->current()->actor(), $this->agent];

        $this->inboxId = $this->inboxes()->create(label: 'Talk', members: $members)->id;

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
     * Records that the agent read the message.
     */
    private function read(string $messageId): void
    {
        $command = new ReadMessagesCommand([$this->inboxId], [$messageId => 1]);

        $this->asActor($this->agent, fn (): mixed => $this->dispatch($command));
    }

    /**
     * Starts a turn of the agent in the inbox.
     */
    private function startTurn(): void
    {
        $this->startTurnIn($this->inboxId);
    }

    /**
     * Starts a turn of the agent in another inbox of the user.
     */
    private function startTurnElsewhere(DriverRunType $type = DriverRunType::Turn): void
    {
        $inbox = $this->inboxes()->create(label: 'Elsewhere', members: [$this->actor(), $this->agent]);

        $this->startTurnIn($inbox->id, $type);
    }

    /**
     * Starts a turn of the agent in the given inbox.
     */
    private function startTurnIn(string $inboxId, DriverRunType $type = DriverRunType::Turn): void
    {
        $this->dispatch(
            new CreateDriverRunCommand(
                $this->agent->actorId(),
                $inboxId,
                DriverRun::hashOf('token'),
                StreamJsonDriver::class,
                $type,
                workingFolder: None::create(),
            ),
        );
    }

    /**
     * Answers the message on purpose, as the agent.
     */
    private function answer(string $messageId): void
    {
        $this->asActor(
            $this->agent,
            fn (): mixed => $this->inboxes()->send($this->inboxId, 'The blue one.', new Some($messageId)),
        );
    }

    /**
     * What the agent's driver is answered for each of that many shell lines.
     *
     * @param  int  $count
     * @return list<HookDecision>
     */
    private function decisionsOfToolUses(int $count): array
    {
        return array_map(
            fn (): HookDecision => $this->listen(HookType::ToolRequested, ToolType::Shell)->decision,
            range(1, $count),
        );
    }

    /**
     * The answer to the agent's driver at the moment.
     *
     * @param  HookType  $moment
     * @param  ToolType  $toolType
     * @param  array<string, mixed>  $payload
     * @return HookResponse
     */
    private function listen(HookType $moment, ToolType $toolType, array $payload = []): HookResponse
    {
        $call = new HookCall($moment->value, $payload, $toolType);

        return $this->asActor(
            $this->agent,
            fn (): mixed => $this->dispatch(new ListenHookCommand($this->agent->actorId(), $call)),
        );
    }

    /**
     * Gives the agent a prompt through its open run, which keeps it.
     */
    private function receivePrompt(string $prompt): void
    {
        $call = new HookCall(HookType::PromptSubmitted->value, ['prompt' => $prompt], ToolType::Other);
        $runId = DriverRun::query()->forActors([$this->agent->actorId()])->sole()->id;

        $this->asActor($this->agent, fn (): mixed => $this->dispatch(new ReceiveHookCallCommand($runId, $call)));
    }

    /**
     * How many tools the agent may use before it answers.
     */
    private function limit(): int
    {
        return $this->app->make(Settings::class)->numberOf(ReplyToMessageState::TOOL_USES_BEFORE_REPLYING);
    }

    /**
     * Writes a message as the signed-in user; gives back its id.
     */
    private function write(): string
    {
        return $this->inboxes()->send($this->inboxId, 'Which one?')->id;
    }

    /**
     * Writes a message as another agent of the inbox; gives back its id.
     */
    private function writeAsAgent(): string
    {
        return $this->writeAs($this->agentOn($this->codexAccount('Agent')));
    }

    /**
     * Adds the agent to the inbox and writes a message as that agent; gives back its id.
     */
    private function writeAs(AgentResource $writer): string
    {
        $this->dispatch(new AddInboxMemberCommand($this->inboxId, $writer->actorId()));

        return $this->asActor($writer, fn (): string => $this->inboxes()->send($this->inboxId, 'Which one?')->id);
    }

    /**
     * How many answers the agent owes.
     */
    private function owedCountOf(Actor $agent): int
    {
        return ActorFrame::query()->forActor($agent->actorId())->forTypes(['agents.reply_to_message'])->count();
    }

    /**
     * The inboxes domain.
     */
    private function inboxes(): InboxesApi
    {
        return $this->domain(InboxesApi::class);
    }
}
