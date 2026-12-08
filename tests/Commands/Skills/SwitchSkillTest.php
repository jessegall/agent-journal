<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Resolvers\Skills\DisabledSkillKeysResolver;
use App\Resolvers\Skills\DisabledSkillResolver;
use App\Skills\Commands\SwitchSkill\SwitchSkillCommand;
use App\Skills\Dtos\SkillKey;
use App\Skills\Enums\SkillSwitch;
use App\Skills\Exceptions\SkillAlwaysOn;
use App\Skills\Exceptions\SkillMissing;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner switches a skill off for the whole journal once and on again; the journal's own skill cannot be switched
 * off, and an unknown skill is refused either way.
 */
#[TestsCommand(SwitchSkillCommand::class)]
final class SwitchSkillTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_skill_switched_off_twice_is_off_once(): void
    {
        $this->journal->asOwner(new SwitchSkillCommand(skill: 'journal-shell', switch: SkillSwitch::Off));
        $this->journal->asOwner(new SwitchSkillCommand(skill: 'journal-shell', switch: SkillSwitch::Off));

        $this->assertSame(['journal-shell'], DisabledSkillKeysResolver::all()->resolve());
    }

    public function test_the_journal_skill_cannot_be_switched_off(): void
    {
        $this->expectException(SkillAlwaysOn::class);

        $this->journal->asOwner(new SwitchSkillCommand(skill: 'journal', switch: SkillSwitch::Off));
    }

    public function test_an_unknown_skill_is_refused(): void
    {
        $this->expectException(SkillMissing::class);

        $this->journal->asOwner(new SwitchSkillCommand(skill: 'no-such-skill', switch: SkillSwitch::Off));
    }

    public function test_the_switched_off_skill_is_found_by_its_key(): void
    {
        $this->journal->asOwner(new SwitchSkillCommand(skill: 'journal-shell', switch: SkillSwitch::Off));

        $this->assertNotNull(
            DisabledSkillResolver::of(SkillKey::fromString('journal-shell'))->optional()->resolve()->getOrElse(null),
        );
    }

    public function test_a_switched_off_skill_is_on_again(): void
    {
        $this->journal->asOwner(new SwitchSkillCommand(skill: 'journal-shell', switch: SkillSwitch::Off));
        $this->journal->asOwner(new SwitchSkillCommand(skill: 'journal-shell', switch: SkillSwitch::On));

        $this->assertSame([], DisabledSkillKeysResolver::all()->resolve());
    }

    public function test_a_skill_that_is_on_stays_on(): void
    {
        $this->journal->asOwner(new SwitchSkillCommand(skill: 'journal-shell', switch: SkillSwitch::On));

        $this->assertSame([], DisabledSkillKeysResolver::all()->resolve());
    }

    public function test_an_unknown_skill_is_refused_on_switching_on(): void
    {
        $this->expectException(SkillMissing::class);

        $this->journal->asOwner(new SwitchSkillCommand(skill: 'no-such-skill', switch: SkillSwitch::On));
    }
}
