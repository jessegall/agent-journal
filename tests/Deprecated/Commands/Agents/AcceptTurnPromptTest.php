<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Actors\AttentionOrigin;
use App\Agents\Commands\AcceptTurnPrompt\AcceptTurnPromptCommand;
use App\Agents\Commands\StartTurn\StartTurnCommand;
use App\Bus\Contracts\CommandBus;
use App\Sessions\Data\TurnRequest;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * A turn counts as delivered only when the driver hands in exactly the prompt the turn was decided with; another
 * prompt leaves it undelivered. A delivered prompt reads the chat messages it carried whole, and the turn keeps
 * which messages it answers.
 */
#[TestsCommand(AcceptTurnPromptCommand::class)]
final class AcceptTurnPromptTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['agent_stacks', 'messages', 'message_reads'];

    private const string PROMPT = 'Read your new messages.';

    public function test_the_turns_prompt_marks_it_delivered_and_another_does_not(): void
    {
        $this->journal->owner()->agent('Writer')->actAs('Writer');
        $session = $this->journal->sessionCalled('Writer');
        $turn = $session->createSessionTurn(TurnRequest::forSession($session, self::PROMPT, ['message:1']));
        $bus = $this->app->make(CommandBus::class);

        $bus->run(new AcceptTurnPromptCommand($session->id, $turn->id, 'Something else.'));
        $isDeliveredByAnother = $turn->refresh()->prompt_accepted_at !== null;
        $bus->run(new AcceptTurnPromptCommand($session->id, $turn->id, self::PROMPT."\n"));

        $this->assertSame([false, true], [$isDeliveredByAnother, $turn->refresh()->prompt_accepted_at !== null]);
    }

    public function test_an_accepted_prompt_reads_the_chat_message_it_carried_and_leaves_another_unread(): void
    {
        $this->journal->owner()->agent('Planner')->agent('Writer')->sharedInbox('Writer', 'Planner');
        $inbox = $this->journal->sharedInboxOf('Writer', 'Planner');
        $carried = $this->journal->postMessage('Planner', $inbox, 'Build it.')->id;
        $other = $this->journal->postMessage('Planner', $inbox, 'And test it.')->id;
        $session = $this->journal->sessionCalled('Writer');
        $key = AttentionOrigin::message($carried)->keyFor($this->journal->actorCalled('Writer'));
        $request = TurnRequest::forSession($session, self::PROMPT, [$key]);
        $this->journal->asSystem(new StartTurnCommand($request), 'turn start');

        $this->journal->runAs('Writer', new AcceptTurnPromptCommand($session->id, $request->id, self::PROMPT));

        $writer = $this->journal->agentCalled('Writer');
        $this->assertSame([false, true], [$writer->hasUnreadMessage($carried), $writer->hasUnreadMessage($other)]);

        $turn = $session->refresh()->turnOf($request->id)->get();
        $newestReceipt = $turn->newestCarriedMessage;
        $this->assertSame([[$inbox->id], $carried], [$turn->carriedInboxIds(), $newestReceipt->message_id]);
    }
}
