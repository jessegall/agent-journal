<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Resolvers\Skills\SkillRevisionResolver;
use App\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Skills\Commands\RestoreSkill\RestoreSkillCommand;
use App\Skills\Commands\ReviseSkill\ReviseSkillCommand;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Models\Skill;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestId;
use Tests\TestCase;

/**
 * Restoring an old revision appends its content as a new revision.
 */
#[TestsCommand(RestoreSkillCommand::class)]
final class RestoreSkillTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'skill_generations',
        'skill_requests',
        'skill_revisions',
        'skills',
        'number_groups',
        'shell_receipts',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->actAsUserId(TestId::of(7));
    }

    public function test_restore_appends_the_old_content_as_a_new_revision(): void
    {
        $created = $this->runCommand(
            new CreateSkillCommand(key: 'user-review-notes', requestId: 'create-1', draft: $this->draft('First.')),
        );
        $this->runCommand(
            new ReviseSkillCommand(skill: $created->skillId, expectedRevision: 1, requestId: 'revise-1', draft: $this->draft('Second.')),
        );
        $restored = $this->runCommand(
            new RestoreSkillCommand(skill: $created->skillId, revision: 1, expectedRevision: 2, requestId: 'restore-1'),
        );
        $skill = Skill::query()->whereKey($created->skillId)->firstOrFail();

        $this->assertSame(3, $restored->revision);
        $this->assertSame('First.', $skill->currentRevision()->firstOrFail()->sections[0]->content);
        $this->assertSame('Second.', SkillRevisionResolver::numbered($skill, 2)->resolve()->sections[0]->content);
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
}
