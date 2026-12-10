<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Agents;

use App\Agents\Commands\OfferTurnWork\OfferTurnWorkCommand;
use App\Agents\Commands\OpenObservedTurn\OpenObservedTurnCommand;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\TurnOriginReceipt;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Work offered at a terminal turn's stop is taken by that turn: its origins are kept once on the turn.
 */
#[TestsCommand(OfferTurnWorkCommand::class)]
final class OfferTurnWorkTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_running_turn_takes_the_offered_works_origins_once(): void
    {
        $session = $this->journal->owner()->idleAgent('Chat')->startSession('Chat', 'Chat', 'terminal-claude')->sessionOf('Chat');
        $request = TurnRequest::forSession($session, 'Fix the build.', []);
        $this->journal->asOwner(new OpenObservedTurnCommand($request));
        $offer = new OfferTurnWorkCommand($session->id, $request->id, ['message:1', 'message:2']);

        $this->journal->asOwner($offer);
        $this->journal->asOwner($offer);

        $origins = TurnOriginReceipt::query()->where('turn_id', $request->id)->orderBy('origin_key')->pluck('origin_key')->all();
        $this->assertSame(['message:1', 'message:2'], $origins);
    }
}
