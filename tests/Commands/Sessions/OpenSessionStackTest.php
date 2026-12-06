<?php

declare(strict_types=1);

namespace Tests\Commands\Sessions;

use App\Projects\Exceptions\ModelMissing;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\Sessions\Commands\OpenSessionStack\OpenSessionStackCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(OpenSessionStackCommand::class)]
final class OpenSessionStackTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_it_opens_the_base_stack_once(): void
    {
        $session = $this->journal->owner()->idleAgent('Writer')->openSession('Writer', 'First')->sessionCalled('First');
        $command = new OpenSessionStackCommand($session->id);
        $this->assertTrue(AgentStackRecordResolver::activeFor($session->target)->resolve()->isEmpty());

        $this->journal->asSystem($command);
        $opened = AgentStackRecordResolver::activeFor($session->target)->resolve()->get();
        $opened->frames->assertBottom();
        $this->journal->asSystem($command);

        $current = AgentStackRecordResolver::activeFor($session->target)->resolve()->get();
        $this->assertSame($opened->id, $current->id);
        $this->assertEquals($opened->frames, $current->frames);
    }

    public function test_it_refuses_a_missing_session(): void
    {
        $this->expectException(ModelMissing::class);

        $this->journal->asSystem(new OpenSessionStackCommand(strtolower((string) Str::ulid())));
    }
}
