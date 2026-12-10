<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Skills;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\LiveValueInvalidated;
use App\Deprecated\Resolvers\Skills\DisabledSkillKeysResolver;
use App\Deprecated\Skills\Commands\SwitchSkill\SwitchSkillCommand;
use App\Deprecated\Skills\Enums\SkillSwitch;
use App\Deprecated\Skills\Exceptions\SkillAlwaysOn;
use App\Deprecated\Skills\Exceptions\SkillMissing;
use App\Deprecated\Skills\Models\DisabledSkill;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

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

    public function test_switching_a_skill_on_again_refreshes_the_skills_list(): void
    {
        $this->journal->asOwner(new SwitchSkillCommand(skill: 'journal-shell', switch: SkillSwitch::Off));
        Event::fake([LiveValueInvalidated::class]);

        $this->journal->asOwner(new SwitchSkillCommand(skill: 'journal-shell', switch: SkillSwitch::On));

        Event::assertDispatched(
            LiveValueInvalidated::class,
            fn (LiveValueInvalidated $change) => $change->broadcastAs() === PageData::Skills->eventName(),
        );
        Event::assertNotDispatched(
            LiveValueInvalidated::class,
            fn (LiveValueInvalidated $change) => $change->broadcastAs() === PageData::TasksList->eventName(),
        );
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

        $this->assertTrue(DisabledSkill::query()->ofSkill('journal-shell')->exists());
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
