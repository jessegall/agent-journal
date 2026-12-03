<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\AcceptTurnPrompt\AcceptTurnPromptCommand;
use App\Bus\Contracts\CommandBus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Resources\TurnRequest;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A turn counts as delivered only when the driver hands in exactly the prompt the turn was decided with; another
 * prompt leaves it undelivered.
 */
#[TestsCommand(AcceptTurnPromptCommand::class)]
final class AcceptTurnPromptTest extends TestCase
{
    use RefreshHookDatabase;

    private const string PROMPT = 'Read your new messages.';

    public function test_the_turns_own_prompt_marks_it_delivered_and_another_does_not(): void
    {
        $this->journal->owner()->agent('Writer')->actAs('Writer');
        $session = $this->journal->sessionCalled('Writer');
        $turn = SessionTurn::create(TurnRequest::forSession($session, self::PROMPT, ['message:1']));
        $bus = $this->app->make(CommandBus::class);

        $bus->run(new AcceptTurnPromptCommand($session->id, $turn->id, 'Something else.'));
        $isDeliveredByAnother = $turn->refresh()->prompt_accepted_at !== null;
        $bus->run(new AcceptTurnPromptCommand($session->id, $turn->id, self::PROMPT."\n"));

        $this->assertSame([false, true], [$isDeliveredByAnother, $turn->refresh()->prompt_accepted_at !== null]);
    }
}
