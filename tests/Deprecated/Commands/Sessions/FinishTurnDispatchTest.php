<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Sessions\Commands\FinishTurnDispatch\FinishTurnDispatchCommand;
use App\Deprecated\Sessions\Commands\QueueTurnDispatch\QueueTurnDispatchCommand;
use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\Models\TurnDispatch;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A finished dispatch has nothing more to start: no request and no time it is due.
 */
#[TestsCommand(FinishTurnDispatchCommand::class)]
final class FinishTurnDispatchTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_dispatch_finishes(): void
    {
        $session = $this->journal->owner()->idleAgent('Main')->startSession('Main', 'Main')->sessionCalled('Main');
        $request = TurnRequest::forSession($session, 'Look at your messages.', ['origin-1']);
        $this->journal->asSystem(new QueueTurnDispatchCommand($request));
        $dispatch = TurnDispatch::query()->sole();

        $this->journal->asSystem(new FinishTurnDispatchCommand($dispatch->id));

        $dispatch->refresh();
        $this->assertSame([null, null], [$dispatch->request, $dispatch->due_at]);
    }
}
