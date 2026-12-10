<?php

declare(strict_types=1);

namespace Tests\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Inboxes\Events\InboxLeft;
use App\Messages\Events\MessageSent;
use App\Messages\Models\Message;
use App\Deprecated\Processes\Contracts\ShellCommandParser;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Data\ReplyBudget;
use App\Deprecated\States\Listeners\RunStateCommand;
use App\Deprecated\States\ReplyMessageState;
use App\Deprecated\States\StartPayloads\ReplyMessageStart;
use App\Deprecated\States\StateBuilder;
use Tests\Fixtures\Hooks\ListedCommandParser;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\SessionHook;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\TestCase;

/**
 * The answer message state, driven on the real engine: the agent's own reply or reaction, or leaving the inbox, ends
 * it; each tool use takes one off its budget, and once the budget is spent every write and the stop are refused.
 * It is also the worked example of a state scenario.
 */
#[TestsState(ReplyMessageState::class)]
final class ReplyMessageStateTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    private const string INBOX = '01arz3ndektsv4rrffq69g5fav';

    private const string MESSAGE = 'message-1';

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(ReplyBudget::class, new ReplyBudget(2));
        $this->app->scoped(ShellCommandParser::class, fn () => new ListedCommandParser());
        $this->journal->owner()->agent('Writer')->agent('Other');
        $this->journal->pushState('Writer', $this->replying());
    }

    public function test_a_pushed_state_stays_until_its_agent_replies(): void
    {
        $this->journal->stateOn('Writer', $this->replying(), fn (StateHandle $replying) => $replying
            ->steps(
                [$this->sent($this->journal->actorCalled('Owner'))],
                fn (StateAssert $state) => $state->isLive(),
            )
            ->steps(
                [$this->sent($this->journal->actorCalled('Other'))],
                fn (StateAssert $state) => $state->isLive(),
            )
            ->steps([$this->sent($this->agent())], fn (StateAssert $state) => $state->isFinished()));
    }

    public function test_a_reply_to_another_message_does_not_reply_it(): void
    {
        $this->journal->stateOn('Writer', $this->replying(), fn (StateHandle $replying) => $replying->event(
            new MessageSent('reply-1', self::INBOX, 2, 'message-9', $this->agent()),
            fn (StateAssert $state) => $state->isLive(),
        ));
    }

    public function test_the_agent_leaving_the_inbox_ends_it(): void
    {
        $this->journal->stateOn('Writer', $this->replying(), fn (StateHandle $replying) => $replying
            ->event(new InboxLeft('inbox-9', $this->agent()), fn (StateAssert $state) => $state->isLive())
            ->event(
                new InboxLeft(self::INBOX, $this->agent()),
                fn (StateAssert $state) => $state->isFinished(),
            ));
    }

    public function test_each_tool_use_takes_one_off_the_budget_and_then_it_refuses_a_write(): void
    {
        $this->journal->stateOn('Writer', $this->replying(), fn (StateHandle $replying) => $replying
            ->steps([
                SessionHook::toolFinished(),
                SessionHook::shell('composer update'),
            ], fn (StateAssert $state) => $state
                ->where('toolUses', 1)
                ->replies(ReplyType::Delegate))
            ->steps([
                SessionHook::toolFinished(),
                SessionHook::shell('composer update'),
            ], fn (StateAssert $state) => $state
                ->where('toolUses', 2)
                ->replies(ReplyType::Deny))
            ->shell(
                'git status',
                fn (StateAssert $state) => $state->replies(ReplyType::Delegate),
            ));
    }

    public function test_a_stop_is_refused_until_it_is_replied(): void
    {
        $this->journal->stateOn('Writer', $this->replying(), fn (StateHandle $replying) => $replying
            ->stop(fn (StateAssert $state) => $state->replies(ReplyType::Deny))
            ->steps([$this->sent($this->agent())], fn (StateAssert $state) => $state->isFinished()));
    }

    public function test_a_stop_whose_closing_words_reply_to_the_message_by_tag_passes(): void
    {
        $tagged = SessionHook::stop('turn-1', $this->replyTo(1));
        // This state and then the turn state send the reply into this test's made-up inbox, which the send refuses.
        $this->journal->expectListenerFailure(RunStateCommand::class, 2);

        $this->journal->stateOn('Writer', $this->replying(), fn (StateHandle $replying) => $replying
            ->steps([$tagged], fn (StateAssert $state) => $state->replies(ReplyType::Delegate)));
    }

    public function test_a_stop_tagged_for_another_message_is_refused_and_its_reply_still_sent(): void
    {
        $tagged = SessionHook::stop('turn-1', $this->replyTo(2));
        // The reply is sent before the refusal, into this test's made-up inbox, which the send refuses.
        $this->journal->expectListenerFailure(RunStateCommand::class);

        $this->journal->stateOn('Writer', $this->replying(), fn (StateHandle $replying) => $replying
            ->steps([$tagged], fn (StateAssert $state) => $state->replies(ReplyType::Deny)));
    }

    public function test_a_file_edit_passes_until_the_budget_is_spent(): void
    {
        $this->journal->stateOn('Writer', $this->replying(), fn (StateHandle $replying) => $replying
            ->fileEdit(
                'app/Thing.php',
                fn (StateAssert $state) => $state->replies(ReplyType::Delegate),
            )
            ->steps([
                SessionHook::toolFinished(),
                SessionHook::toolFinished('pwd'),
                SessionHook::fileEdit('app/Thing.php'),
            ], fn (StateAssert $state) => $state->replies(ReplyType::Deny)));
    }

    public function test_a_stop_right_after_a_refused_one_passes(): void
    {
        $this->journal->stateOn('Writer', $this->replying(), fn (StateHandle $replying) => $replying
            ->stop(fn (StateAssert $state) => $state->replies(ReplyType::Deny))
            ->stopAfterRefusal(
                fn (StateAssert $state) => $state->replies(ReplyType::Delegate),
            ));
    }

    public function test_a_tick_leaves_it_as_it_was(): void
    {
        $this->journal->stateOn('Writer', $this->replying(), fn (StateHandle $replying) => $replying
            ->tick(fn (StateAssert $state) => $state->isLive()));
    }

    /**
     * The state of a message held in memory only: it keeps what it needs of the message in its own values.
     */
    private function replying(): AgentState
    {
        $message = new Message();
        $message->id = self::MESSAGE;
        $message->number = 1;
        $message->inbox_id = self::INBOX;
        $writer = $this->journal->agentCalled('Writer')->id;

        return $this->app->make(StateBuilder::class)->make(new ReplyMessageStart($message, $writer));
    }

    private function sent(ActorReference $sender): MessageSent
    {
        return new MessageSent('reply-1', self::INBOX, 2, self::MESSAGE, $sender);
    }

    private function agent(): ActorReference
    {
        return $this->journal->actorCalled('Writer');
    }

    /**
     * Closing words that reply to the message of this number in the state's inbox.
     */
    private function replyTo(int $number): string
    {
        $inbox = strtoupper(self::INBOX);

        return "![reply:inbox={$inbox},message={$number}] Done.";
    }
}
