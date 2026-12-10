<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Sessions\Commands\QueueTurnDispatch\QueueTurnDispatchCommand;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Models\TurnDispatch;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A turn request waits for the dispatcher to start it.
 */
#[TestsCommand(QueueTurnDispatchCommand::class)]
final class QueueTurnDispatchTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_request_waits_for_the_dispatcher(): void
    {
        $session = $this->journal->owner()->idleAgent('Main')->startSession('Main', 'Main')->sessionCalled('Main');
        $request = TurnRequest::forSession($session, 'Look at your messages.', ['origin-1']);

        $this->journal->asSystem(new QueueTurnDispatchCommand($request));

        $this->assertSame($request->id, TurnDispatch::query()->sole()->request?->id);
    }
}
