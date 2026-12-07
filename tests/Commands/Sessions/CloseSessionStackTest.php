<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Records\Exceptions\RecordUnavailable;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Sessions\Commands\CloseSessionStack\CloseSessionStackCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(CloseSessionStackCommand::class)]
final class CloseSessionStackTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_closes_the_stack_once(): void
    {
        $session = $this->journal->owner()->agent('Writer')->sessionOf('Writer');
        $stack = AgentStackRecordResolver::activeAuthorizedFor($session->target)->resolve()->get();
        $command = new CloseSessionStackCommand($session->id);

        $this->journal->asSystem($command);
        $closedAt = $stack->refresh()->closed_at;
        $this->journal->asSystem($command);

        $this->assertNotNull($closedAt);
        $this->assertEquals($closedAt, $stack->refresh()->closed_at);
        $this->assertTrue(AgentStackRecordResolver::activeAuthorizedFor($session->target)->resolve()->isEmpty());
    }

    public function test_a_reserved_session_can_close_without_a_stack(): void
    {
        $session = $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'First')->sessionCalled('First');

        $this->journal->asSystem(new CloseSessionStackCommand($session->id));

        $this->assertTrue(AgentStackRecordResolver::activeAuthorizedFor($session->target)->resolve()->isEmpty());
    }

    public function test_it_refuses_a_missing_session(): void
    {
        $this->expectException(RecordUnavailable::class);

        $this->journal->asSystem(new CloseSessionStackCommand(strtolower((string) Str::ulid())));
    }
}
