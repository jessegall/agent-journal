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
            ->where('details.1.name', 'agents')
            ->where('triggers.isAtStart', false)
            ->where('triggers.rows', []));

        $save = $page->inertiaProps('textAddress.saveHref');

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

    public function test_a_trigger_is_added_changed_and_removed_on_the_page(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $skill = $this->skill();
        $href = route('skills.details', $skill->id);
        $save = $this->get($href)->inertiaProps('triggers.saveHref');

        $row = [
            'key' => 'message.word',
            'words' => ['interview'],
        ];

        $this->from($href)->post($save, [
            'triggers' => [$row],
            'triggerVersion' => 1,
        ]);

        $this->get($href)->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('triggers.version', 2)
            ->where('triggers.rows.0.key', 'message.word')
            ->where('triggers.rows.0.chips.0.text', 'interview')
            ->where('triggers.rows.0.isBuiltIn', false)
            ->missing('triggerForms')
            ->reloadOnly('triggerForms', static fn (AssertableInertia $read) => $read->has('triggerForms.0.inputs')));

        $this->from($href)->post($save, [
            'triggers' => [],
            'triggerVersion' => 1,
        ])
            ->assertSessionHasErrors('triggerVersion');

        $this->from($href)->post($save, [
            'triggers' => [],
            'triggerVersion' => 2,
        ])->assertSessionHasNoErrors();

        $this->assertSame([], Skill::query()->findOrFail($skill->id)->triggers);
    }

    public function test_a_row_that_does_not_fit_is_refused_with_its_field(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $skill = $this->skill();
        $href = route('skills.details', $skill->id);
        $save = $this->get($href)->inertiaProps('triggers.saveHref');

        $row = [
            'key' => 'message.word',
            'words' => ['one two three four five six'],
        ];

        $this->from($href)->post($save, ['triggers' => [$row]])->assertSessionHasErrors('words');

        $this->assertSame([], Skill::query()->findOrFail($skill->id)->triggers);
    }

    public function test_the_forms_of_typed_words_are_read_when_asked(): void
    {
        $this->actor();

        $skill = $this->skill();

        $this->get(route('skills.details', [
            'skill' => $skill->id,
            'words' => ['voice memo'],
        ]))
            ->assertInertia(static fn (AssertableInertia $page) => $page
                ->missing('triggerPlurals')
                ->reloadOnly('triggerPlurals', static fn (AssertableInertia $read) => $read
                    ->where('triggerPlurals.0.forms', ['voice memo', 'voice memos'])));
    }

    public function test_a_removed_shipped_trigger_is_shown_and_restored_beside_the_users_own(): void
    {
        $this->actingOwner();

        $this->journalSkill();

        $skill = Skill::query()->shippedAs('transcripts')->sole();
        $href = route('skills.details', $skill->id);
        $save = $this->get($href)->inertiaProps('triggers.saveHref');
        $shipped = $this->get($href)->inertiaProps('triggers.rows');

        $own = [
            'key' => 'message.word',
            'words' => ['interview'],
        ];

        $this->assertNull($this->get($href)->inertiaProps('triggers.restoreHref'));

        $this->from($href)->post($save, ['triggers' => [$own]]);

        $restore = $this->get($href)->inertiaProps('triggers.restoreHref');
        $original = $this->get($href)->inertiaProps('triggers.original');

        $this->assertCount(count($shipped), $original);

        $this->from($href)->post($restore);

        $this->assertCount(count($shipped) + 1, Skill::query()->findOrFail($skill->id)->triggers);
    }
}
