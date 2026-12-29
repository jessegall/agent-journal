<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use Domain\Skills\Http\Pages\SkillDetailsPage;
use Domain\Skills\Models\Skill;
use Domain\Skills\Tests\Support\SeedsSkills;
use Domain\Skills\Tests\Support\ShipsSkills;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillDetailsPage::class)]
final class SkillDetailsPageTest extends EngineTestCase
{
    use SeedsSkills;
    use ShipsSkills;

    public function test_when_to_read_it_and_whether_every_agent_must_are_saved_by_their_names(): void
    {
        $this->actor();

        $skill = $this->skill();
        $href = route('skills.details', $skill->id);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('details.0.name', 'description')
            ->where('details.0.value', $skill->description)
            ->where('details.1.name', 'required')
            ->where('details.1.value', '0'));

        $save = $page->inertiaProps('text.saveHref');

        $this->from($href)->post($save, ['required' => '1']);
        $this->from($href)->post($save, ['description' => '']);

        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'is_required' => true,
            'description' => '',
        ]);
    }

    public function test_a_changed_shipped_skill_shows_the_original_when_asked(): void
    {
        $this->actingOwner();

        $skill = $this->journalSkill();

        $this->rewrite($skill, 'Mine.');

        $this->get(route('skills.details', $skill->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->missing('originals')
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read
                ->has('originals', 1)
                ->where('originals.0.part', Skill::TEXT_PART)
                ->where('originals.0.hasNewVersion', false)));
    }

    public function test_a_shipped_skill_shows_no_mark_while_it_stands_as_shipped(): void
    {
        $this->actingOwner();

        $skill = $this->journalSkill();

        $this->get(route('skills.show', $skill->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('shipped', null)
            ->missing('originals')
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read->where('originals', [])));
    }

    public function test_a_changed_shipped_skill_offers_a_reset_and_a_new_version_can_be_taken_or_kept(): void
    {
        $this->actingOwner();

        $skill = $this->journalSkill();

        $this->rewrite($skill, 'Mine.');

        $this->get(route('skills.show', $skill->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('shipped.isNewVersion', false)
            ->has('shipped.reset')
            ->where('shipped.take', null));

        $this->ship('Newer.', key: 'journal');

        $this->get(route('skills.show', $skill->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('shipped.isNewVersion', true)
            ->where('shipped.reset', null)
            ->has('shipped.take')
            ->has('shipped.keep')
            ->reloadOnly('originals', static fn (AssertableInertia $read) => $read
                ->where('originals.0.hasNewVersion', true)
                ->has('originals.0.take')
                ->has('originals.0.keep')));
    }
}
