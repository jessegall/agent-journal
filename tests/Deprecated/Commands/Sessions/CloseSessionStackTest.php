<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Sessions\Commands\CloseSessionStack\CloseSessionStackCommand;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(CloseSessionStackCommand::class)]
final class CloseSessionStackTest extends TestCase
{
    use RefreshHookDatabase;
    use ResolvesTargetStacks;

    public function test_it_closes_the_stack_once(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $stack = self::lockedActiveStackOf($session->target)->get();
        $command = new CloseSessionStackCommand($session->id);

        $this->journal->asSystem($command);
        $closedAt = $stack->refresh()->closed_at;
        $this->journal->asSystem($command);

        $this->assertNotNull($closedAt);
        $this->assertEquals($closedAt, $stack->refresh()->closed_at);
        $this->assertTrue(self::lockedActiveStackOf($session->target)->isEmpty());
    }

    public function test_a_reserved_session_can_close_without_a_stack(): void
    {
        $session = $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'First')->sessionCalled('First');

        $this->journal->asSystem(new CloseSessionStackCommand($session->id));

        $this->assertTrue(self::lockedActiveStackOf($session->target)->isEmpty());
    }

    public function test_it_refuses_a_missing_session(): void
    {
        $this->expectException(RecordUnavailable::class);

        $this->journal->asSystem(new CloseSessionStackCommand(strtolower((string) Str::ulid())));
    }
}
