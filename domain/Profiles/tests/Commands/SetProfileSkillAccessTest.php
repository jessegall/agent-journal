<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Exceptions\ProfileMissing;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\Skills\Enums\SkillAccess;
use App\Deprecated\Skills\Exceptions\SkillAlwaysOn;
use Domain\Profiles\Commands\SetProfileSkillAccess\SetProfileSkillAccessCommand;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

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

        $this->journal->asOwner(
            new SetProfileSkillAccessCommand(StartProfileKey::fromString('agent'), skill: 'journal-shell', access: SkillAccess::Mandatory),
        );
        $mandatory = $this->accessesOfMainAgent();
        $this->journal->asOwner(
            new SetProfileSkillAccessCommand(StartProfileKey::fromString('agent'), skill: 'journal-shell', access: SkillAccess::None),
        );
        $none = $this->accessesOfMainAgent();
        $this->journal->asOwner(
            new SetProfileSkillAccessCommand(StartProfileKey::fromString('agent'), skill: 'journal-shell', access: SkillAccess::Access),
        );

        $this->assertSame(
            [['journal-shell' => SkillAccess::Mandatory], ['journal-shell' => SkillAccess::None], []],
            [$mandatory, $none, $this->accessesOfMainAgent()],
        );
    }

    public function test_the_default_access_writes_no_record(): void
    {
        $this->journal->installProfiles();

        $this->journal->asOwner(
            new SetProfileSkillAccessCommand(StartProfileKey::fromString('agent'), skill: 'journal-shell', access: SkillAccess::Access),
        );

        $this->assertSame([], $this->accessesOfMainAgent());
    }

    public function test_the_journal_skill_cannot_be_taken_from_a_profile(): void
    {
        $this->journal->installProfiles();
        $this->expectException(SkillAlwaysOn::class);

        $this->journal->asOwner(
            new SetProfileSkillAccessCommand(StartProfileKey::fromString('agent'), skill: 'journal', access: SkillAccess::None),
        );
    }

    public function test_an_unknown_profile_is_refused(): void
    {
        $this->expectException(ProfileMissing::class);

        $this->journal->asOwner(
            new SetProfileSkillAccessCommand(StartProfileKey::fromString('no-such-profile'), skill: 'journal-shell', access: SkillAccess::None),
        );
    }

    /**
     * @return array<string, SkillAccess>
     */
    private function accessesOfMainAgent(): array
    {
        return KeyedProfileResolver::withKey(StartProfileKey::fromString('agent'))->resolve()->skillAccessByKey();
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
