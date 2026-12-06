<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Resolvers\Skills\DisabledSkillResolver;
use App\Skills\Commands\DisableSkill\DisableSkillCommand;
use App\Skills\Dtos\SkillKey;
use App\Skills\Exceptions\SkillAlwaysOn;
use App\Skills\Exceptions\SkillMissing;
use App\Skills\Models\DisabledSkill;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner switches a skill off for the whole journal once; the journal's own skill and an unknown skill are refused.
 */
#[TestsCommand(DisableSkillCommand::class)]
final class DisableSkillTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_skill_switched_off_twice_is_off_once(): void
    {
        $this->journal->asOwner(new DisableSkillCommand('journal-shell'));
        $this->journal->asOwner(new DisableSkillCommand('journal-shell'));

        $this->assertSame(['journal-shell'], DisabledSkill::resolveKeys());
    }

    public function test_the_journal_skill_cannot_be_switched_off(): void
    {
        $this->expectException(SkillAlwaysOn::class);

        $this->journal->asOwner(new DisableSkillCommand('journal'));
    }

    public function test_an_unknown_skill_is_refused(): void
    {
        $this->expectException(SkillMissing::class);

        $this->journal->asOwner(new DisableSkillCommand('no-such-skill'));
    }

    public function test_the_switched_off_skill_is_found_by_its_key(): void
    {
        $this->journal->asOwner(new DisableSkillCommand('journal-shell'));

        $this->assertNotNull(DisabledSkillResolver::of(SkillKey::fromString('journal-shell'))->optional()->resolve()->getOrElse(null));
    }
}
