<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Skills\Commands\CreateSkill\CreateSkillCommand;
use App\Skills\Commands\RefreshRequestedSkills\RefreshRequestedSkillsCommand;
use App\Skills\Dtos\SectionDraft;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Models\SkillGeneration;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestId;
use Tests\TestCase;

/**
 * The catalogue is refreshed only when a stored skill change asked for it; with no request waiting nothing is made.
 */
#[TestsCommand(RefreshRequestedSkillsCommand::class)]
final class RefreshRequestedSkillsTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'skill_generations',
        'skill_requests',
        'skill_revisions',
        'skills',
        'number_groups',
        'shell_receipts',
        'profile_revisions',
        'profiles',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->installProfiles();
    }

    public function test_nothing_is_refreshed_without_a_request(): void
    {
        $this->journal->asSystem(new RefreshRequestedSkillsCommand());

        $this->assertSame(0, SkillGeneration::query()->count());
    }

    public function test_a_stored_skill_change_is_refreshed(): void
    {
        $this->journal->actAsUserId(TestId::of(7));
        $this->journal->run(new CreateSkillCommand(
            'create-1',
            'user-review-notes',
            new SkillDraft('Review notes', 'Read.', [new SectionDraft('notes', 'Notes', 'Text.')], ''),
        ));

        $this->journal->asSystem(new RefreshRequestedSkillsCommand());

        $this->assertSame(1, SkillGeneration::query()->count());
    }
}
