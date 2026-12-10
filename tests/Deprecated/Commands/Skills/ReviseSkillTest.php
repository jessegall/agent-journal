<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Skills;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Deprecated\Skills\Commands\ReviseSkill\ReviseSkillCommand;
use App\Deprecated\Skills\Data\SkillRevisionResult;
use App\Deprecated\Skills\Dtos\SectionDraft;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Exceptions\SkillRevisionConflict;
use App\Deprecated\Skills\Models\Skill;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;
use Throwable;

/**
 * A revise gives the next revision and keeps the first readable, a restore appends an earlier revision's content as
 * the next one, and a revise against an old revision is refused naming the latest.
 */
#[TestsCommand(ReviseSkillCommand::class)]
final class ReviseSkillTest extends TestCase
{
    use CommitsHookRecords;

    private const string REVISION_CONFLICT = 'is at revision 2 now';

    private const array TABLES = [
        'skill_generations',
        'skill_requests',
        'skill_revisions',
        'skills',
        'number_groups',
        'shell_receipts',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->actAsUserId(TestId::of(7));
    }

    public function test_create_gives_revision_1_and_revise_gives_2_keeping_1_readable(): void
    {
        $created = $this->runCommand(
            new CreateSkillCommand('create-1', 'user-review-notes', $this->draft('First.')),
        );
        $revised = $this->runCommand(
            new ReviseSkillCommand('revise-1', $created->skillId, 1, $this->draft('Second.')),
        );

        $this->assertSame(1, $created->revision);
        $this->assertSame(2, $revised->revision);
        $this->assertTrue($revised->isPublicationPending);
        $actual = Skill::query()->whereKey(
            $created->skillId,
        )->firstOrFail()->revisions()->atRevision(1)->firstOrFail()->sections[0]->content;
        $this->assertSame(
            'First.',
            $actual,
        );
    }

    public function test_a_revise_against_an_old_revision_is_refused_naming_the_latest(): void
    {
        $created = $this->runCommand(
            new CreateSkillCommand('create-1', 'user-review-notes', $this->draft('First.')),
        );
        $this->runCommand(
            new ReviseSkillCommand('revise-1', $created->skillId, 1, $this->draft('Second.')),
        );

        $this->assertRefused(
            SkillRevisionConflict::class,
            new ReviseSkillCommand('revise-2', $created->skillId, 1, $this->draft('Third.')),
            self::REVISION_CONFLICT,
        );
    }

    public function test_restore_appends_the_old_content_as_a_new_revision(): void
    {
        $created = $this->runCommand(
            new CreateSkillCommand('create-1', 'user-review-notes', $this->draft('First.')),
        );
        $this->runCommand(
            new ReviseSkillCommand('revise-1', $created->skillId, 1, $this->draft('Second.')),
        );
        $restored = $this->runCommand(
            new ReviseSkillCommand('restore-1', $created->skillId, 2, null, 1),
        );
        $skill = Skill::query()->whereKey($created->skillId)->firstOrFail();

        $this->assertSame(3, $restored->revision);
        $this->assertSame('First.', $skill->currentRevision()->firstOrFail()->sections[0]->content);
        $this->assertSame('Second.', $skill->revisions()->atRevision(2)->firstOrFail()->sections[0]->content);
    }

    private function draft(string $text): SkillDraft
    {
        return new SkillDraft(
            'Review notes',
            'Read before reviewing.',
            [new SectionDraft('notes', 'Notes', $text)],
            '',
        );
    }

    /**
     * @param  Command<SkillRevisionResult>  $command
     */
    private function runCommand(Command $command): SkillRevisionResult
    {
        return $this->app->make(CommandBus::class)->run($command)->get();
    }

    /**
     * @param  class-string<Throwable>  $refusal
     * @param  Command<SkillRevisionResult>  $command
     */
    private function assertRefused(string $refusal, Command $command, string $message = ''): void
    {
        try {
            $this->runCommand($command);
        } catch (Throwable $failure) {
            $this->assertInstanceOf($refusal, $failure);
            $this->assertStringContainsString($message, $failure->getMessage());

            return;
        }

        $this->fail("{$refusal} was not thrown.");
    }
}
