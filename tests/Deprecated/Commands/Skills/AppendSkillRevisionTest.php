<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Skills;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Skills\Commands\AppendSkillRevision\AppendSkillRevisionCommand;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Models\Skill;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A skill's next revision is written after its last and becomes current.
 */
#[TestsCommand(AppendSkillRevisionCommand::class)]
final class AppendSkillRevisionTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_next_revision_becomes_current(): void
    {
        $owner = $this->journal->owner()->skill('user-notes', new SkillDraft('Notes', 'Read.', [], ''));
        $skill = Skill::query()->withoutGlobalScopes()->withKey(SkillKey::fromString('user-notes'))->sole();
        $author = ActorReference::of($this->journal->ownerUser());

        $this->journal->asSystem(new AppendSkillRevisionCommand($skill->id, new SkillDraft('Notes', 'Read again.', [], ''), $author));

        $this->assertSame(2, $owner->skillRevisionOf('user-notes')->revision);
    }
}
