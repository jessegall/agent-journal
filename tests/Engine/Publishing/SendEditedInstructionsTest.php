<?php

declare(strict_types=1);

namespace Tests\Engine\Publishing;

use App\Engine\Publishing\Jobs\CompareAgentPublication;
use App\Engine\Publishing\Listeners\SendEditedInstructions;
use App\Engine\Sessions\Events\FileChangesRecorded;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SendEditedInstructions::class)]
final class SendEditedInstructionsTest extends EngineTestCase
{
    #[TestWith(['src/Task.php', false])]
    #[TestWith(['CLAUDE.md', true])]
    #[TestWith(['docs/Rules.MD', true])]
    #[TestWith(['.claude/skills/release/run.sh', true])]
    #[TestWith(['skills/release/run.sh', true])]
    #[TestWith(['src/Skills.php', false])]
    public function test_only_a_file_instructions_can_come_from_has_them_compared_again(string $path, bool $isCompared): void
    {
        Queue::fake();

        event(new FileChangesRecorded('run', 'agent', 'inbox:chat', 'agent', FileChangesRecorded::isInstruction($path)));

        Queue::assertPushedTimes(CompareAgentPublication::class, (int) $isCompared);
    }
}
