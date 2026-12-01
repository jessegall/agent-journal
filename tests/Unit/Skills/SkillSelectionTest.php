<?php

declare(strict_types=1);

namespace Tests\Unit\Skills;

use App\Profiles\BuiltInAuthorizations;
use App\Profiles\Enums\ModelTier;
use App\Skills\Conditions\Conditions;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Enums\SkillAccess;
use App\Skills\Enums\SkillOrigin;
use App\Skills\SkillSelection;
use App\Skills\Values\RenderedSkill;
use App\Skills\Values\SkillAvailability;
use App\Skills\Values\SkillContext;
use App\Skills\Values\SkillEntry;
use App\Skills\Values\StartProfile;
use App\Values\DriverKey;
use App\Values\ProfileBase;
use App\Values\ProfileKey;
use App\Values\ProfileSnapshot;
use App\Values\SkillKey;
use Tests\Fixtures\Profiles\TestStartPolicies;
use Tests\Support\TestActors;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * A selection holds only matching skills that are switched on and that the profile has; the journal's own skill is
 * always given, a mandatory skill that is not selected is left out, and no profile setting selects a skill its
 * condition excludes.
 */
final class SkillSelectionTest extends TestCase
{
    public function test_every_matching_skill_is_given_by_default(): void
    {
        $selection = new SkillSelection()->select($this->skills(), $this->helper(SkillAvailability::everything()));

        $this->assertSame(['journal', 'journal-review'], $selection->selectedKeys());
        $this->assertSame('no_match:grant-not-held', $selection->excluded[0]->reason);
    }

    public function test_a_switched_off_skill_is_left_out_and_says_why(): void
    {
        $availability = SkillAvailability::of(['journal-review'], []);
        $selection = new SkillSelection()->select($this->skills(), $this->helper($availability));

        $this->assertSame(['journal'], $selection->selectedKeys());
        $this->assertSame('disabled', $selection->excluded[1]->reason);
    }

    public function test_a_skill_the_profile_does_not_have_is_left_out_and_says_why(): void
    {
        $availability = SkillAvailability::of([], ['journal-review' => SkillAccess::None]);
        $selection = new SkillSelection()->select($this->skills(), $this->helper($availability));

        $this->assertSame(['journal'], $selection->selectedKeys());
        $this->assertSame('not-assigned', $selection->excluded[1]->reason);
    }

    public function test_the_journal_skill_is_given_even_when_switched_off_or_taken_away(): void
    {
        $availability = SkillAvailability::of(['journal'], ['journal' => SkillAccess::None]);
        $selection = new SkillSelection()->select($this->skills(), $this->helper($availability));

        $this->assertContains('journal', $selection->selectedKeys());
    }

    public function test_a_mandatory_skill_the_condition_excludes_is_left_out_not_refused(): void
    {
        $availability = SkillAvailability::of([], ['journal-main' => SkillAccess::Mandatory]);
        $selection = new SkillSelection()->select($this->skills(), $this->helper($availability));

        $this->assertNotContains('journal-main', $selection->selectedKeys());
        $this->assertSame(['journal-main'], $availability->mandatoryKeys());
    }

    public function test_a_switched_off_mandatory_skill_is_not_mandatory(): void
    {
        $availability = SkillAvailability::of(['journal-review'], ['journal-review' => SkillAccess::Mandatory]);

        $this->assertSame([], $availability->mandatoryKeys());
    }

    public function test_the_digest_changes_with_the_selection(): void
    {
        $all = new SkillSelection()->select($this->skills(), $this->helper(SkillAvailability::everything()));
        $narrowed = new SkillSelection()->select(
            $this->skills(),
            $this->helper(SkillAvailability::of(['journal-review'], [])),
        );

        $this->assertNotSame($all->digest, $narrowed->digest);
        $this->assertSame(
            $all->digest,
            new SkillSelection()->select($this->skills(), $this->helper(SkillAvailability::everything()))->digest,
        );
    }

    /**
     * @return list<SkillEntry>
     */
    private function skills(): array
    {
        return [
            $this->entry('journal', Conditions::everyone()),
            $this->entry('journal-main', Conditions::dispatchesWork()),
            $this->entry('journal-review', Conditions::profiles(ProfileKey::from('journal-reviewer'))),
        ];
    }

    private function entry(string $key, SkillCondition $condition): SkillEntry
    {
        return new SkillEntry(
            SkillKey::from($key),
            $key,
            'Core',
            SkillOrigin::Shipped,
            'A skill.',
            $condition,
            null,
            new RenderedSkill(SkillKey::from($key), "# {$key}\n", hash('sha256', "# {$key}\n")),
        );
    }

    private function helper(SkillAvailability $availability): SkillContext
    {
        $snapshot = ProfileSnapshot::from([
            'key' => ProfileKey::from('journal-reviewer'),
            'revision' => 1,
            'base' => ProfileBase::readOnlySubagent(),
            'instructions' => 'Review.',
            'preferredTier' => ModelTier::Inventive,
            'start' => TestStartPolicies::for(ProfileBase::readOnlySubagent()),
            'authorization' => BuiltInAuthorizations::for(ProfileBase::readOnlySubagent()),
        ]);

        return new SkillContext(
            TestActors::agentIdentity(2),
            TestIds::of(3),
            'main',
            StartProfile::of($snapshot, $availability),
            DriverKey::from('gemini-cli'),
            null,
        );
    }
}
