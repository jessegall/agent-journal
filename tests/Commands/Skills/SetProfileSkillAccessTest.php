<?php

declare(strict_types=1);

namespace Tests\Commands\Skills;

use App\Exceptions\ProfileMissing;
use App\Models\Profiles\Profile;
use App\Models\Skills\ProfileSkill;
use App\Skills\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use App\Skills\Enums\SkillAccess;
use App\Skills\Exceptions\SkillAlwaysOn;
use App\Values\ProfileKey;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner sets what a profile's agents get of a skill: a profile keeps a row only while it differs from the default
 * access, and the journal's own skill and an unknown profile are refused.
 */
#[TestsCommand(SetProfileSkillAccessCommand::class)]
final class SetProfileSkillAccessTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_mandatory_and_none_are_kept_and_access_is_the_default_again(): void
    {
        $this->journal->installProfiles();

        $this->journal->asOwner(new SetProfileSkillAccessCommand('main-agent', 'journal-shell', SkillAccess::Mandatory));
        $mandatory = $this->accessesOfMainAgent();
        $this->journal->asOwner(new SetProfileSkillAccessCommand('main-agent', 'journal-shell', SkillAccess::None));
        $none = $this->accessesOfMainAgent();
        $this->journal->asOwner(new SetProfileSkillAccessCommand('main-agent', 'journal-shell', SkillAccess::Access));

        $this->assertSame(
            [['journal-shell' => SkillAccess::Mandatory], ['journal-shell' => SkillAccess::None], []],
            [$mandatory, $none, $this->accessesOfMainAgent()],
        );
    }

    public function test_the_default_access_writes_no_row(): void
    {
        $this->journal->installProfiles();

        $this->journal->asOwner(new SetProfileSkillAccessCommand('main-agent', 'journal-shell', SkillAccess::Access));

        $this->assertSame([], $this->accessesOfMainAgent());
    }

    public function test_the_journal_skill_cannot_be_taken_from_a_profile(): void
    {
        $this->journal->installProfiles();
        $this->expectException(SkillAlwaysOn::class);

        $this->journal->asOwner(new SetProfileSkillAccessCommand('main-agent', 'journal', SkillAccess::None));
    }

    public function test_an_unknown_profile_is_refused(): void
    {
        $this->expectException(ProfileMissing::class);

        $this->journal->asOwner(new SetProfileSkillAccessCommand('no-such-profile', 'journal-shell', SkillAccess::None));
    }

    /**
     * @return array<string, SkillAccess>
     */
    private function accessesOfMainAgent(): array
    {
        return ProfileSkill::findAccessesOf(Profile::findByKey(ProfileKey::from('main-agent'))->id);
    }
}
