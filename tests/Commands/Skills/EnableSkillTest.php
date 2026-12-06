<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Resolvers\Skills\DisabledSkillResolver;
use App\Skills\Commands\DisableSkill\DisableSkillCommand;
use App\Skills\Commands\EnableSkill\EnableSkillCommand;
use App\Skills\Exceptions\SkillMissing;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner switches a switched-off skill on again; a skill that is on stays on, and an unknown skill is refused.
 */
#[TestsCommand(EnableSkillCommand::class)]
final class EnableSkillTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_switched_off_skill_is_on_again(): void
    {
        $this->journal->asOwner(new DisableSkillCommand('journal-shell'));
        $this->journal->asOwner(new EnableSkillCommand('journal-shell'));

        $this->assertSame([], DisabledSkillResolver::keys()->resolve());
    }

    public function test_a_skill_that_is_on_stays_on(): void
    {
        $this->journal->asOwner(new EnableSkillCommand('journal-shell'));

        $this->assertSame([], DisabledSkillResolver::keys()->resolve());
    }

    public function test_an_unknown_skill_is_refused(): void
    {
        $this->expectException(SkillMissing::class);

        $this->journal->asOwner(new EnableSkillCommand('no-such-skill'));
    }
}
