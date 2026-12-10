<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Sessions;

use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Sessions\Commands\OpenSessionStack\OpenSessionStackCommand;
use App\Deprecated\States\Concerns\ResolvesTargetStacks;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(OpenSessionStackCommand::class)]
final class OpenSessionStackTest extends TestCase
{
    use RefreshHookDatabase;
    use ResolvesTargetStacks;

    public function test_it_opens_the_base_stack_once(): void
    {
        $session = $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'First')->sessionCalled('First');
        $opened = self::lockedActiveStackOf($session->target)->get();
        $opened->frames->assertBottom();

        $this->journal->asSystem(new OpenSessionStackCommand($session->id));

        $current = self::lockedActiveStackOf($session->target)->get();
        $this->assertSame($opened->id, $current->id);
        $this->assertEquals($opened->frames, $current->frames);
    }

    public function test_it_refuses_a_missing_session(): void
    {
        $this->expectException(RecordUnavailable::class);

        $this->journal->asSystem(new OpenSessionStackCommand(strtolower((string) Str::ulid())));
    }
}
