<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use Domain\Skills\Commands\DraftSkill\DraftSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Http\Pages\SkillShowPage;
use Domain\Skills\Tests\Support\SeedsSkills;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillShowPage::class)]
final class SkillShowPageTest extends EngineTestCase
{
    use SeedsSkills;

    public function test_a_skill_opens_on_its_full_page_and_is_saved_there(): void
    {
        $this->actor();

        $skill = $this->skill();
        $href = route('skills.show', $skill->id);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('editor/Editor')
            ->where('text.title', 'Releases')
            ->where('text.titleName', 'name')
            ->where('text.body', self::FIRST_BODY)
            ->where('text.primaryAction', null)
            ->has('panels', 2)
            ->where('breadcrumbs.0.href', route('skills.index')));

        $text = $page->inertiaProps('text');
        $saveHref = $page->inertiaProps('textAddress.saveHref');

        $this->from($href)->post($saveHref, [
            'name' => 'Deploys',
            'body' => 'Tag it, then push.',
            'textVersion' => $text['textVersion'],
        ])->assertRedirect($href);

        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'name' => 'Deploys',
            'body' => 'Tag it, then push.',
        ]);
    }

    public function test_a_draft_opens_for_its_drafter_alone(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftSkillCommand());
        $href = route('skills.show', $draft->id);

        $this->dispatch(new UpdateSkillCommand($draft->id, UpdateSkillData::new(body: 'Half a thought.')));

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.authorLine', __('core.editor.draft_line'))
            ->where('text.primaryAction.label', __('core.editor.actions.publish')));

        $this->withExceptionHandling()->actingAs($this->newActor())->get($href)->assertNotFound();
    }
}
