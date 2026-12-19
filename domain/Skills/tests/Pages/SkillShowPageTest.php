<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\DialogReferenceData;
use App\Http\Support\SafeMarkdown;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Http\Pages\SkillShowPage;
use Domain\Skills\Resources\SkillResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(SkillShowPage::class)]
final class SkillShowPageTest extends EngineTestCase
{
    public function test_the_skill_shows_beside_the_list(): void
    {
        $skill = $this->skill();

        $this->get("/skills/{$skill->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $skill->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.meta', __('skills.from_skill.with_meta', [
                'number' => $skill->number,
                'folder' => $skill->folderName,
            ]))
            ->where('reader.title', 'Messages')
            ->where('reader.subtitle', 'Read before answering messages.')
            ->missing('reader.state')
            ->where('reader.fields.0.value', trans_choice('skills.from_skill.agents', 0, ['count' => 0]))
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf('# Messages'))
            ->where('reader.menu.groups.0.items.0.label', __('skills.actions.edit'))
            ->where('reader.menu.groups.1.items.0.label', 'Make required'));
    }

    public function test_the_edit_form_gives_the_skill_the_text_it_sends(): void
    {
        $skill = $this->skill();
        $forms = $this->get("/skills/{$skill->id}")->inertiaProps('reader.menu.forms');

        $edit = array_find(
            $forms,
            static fn (array $form): bool => $form['dialog']['key'] === DialogReferenceData::to(
                UpdateSkillCommand::class,
            )->key,
        );

        $values = array_column($edit['fields'], 'value', 'name');

        $this->assertSame('Messages', $values['name']);

        $this->from("/skills/{$skill->id}")->post($edit['url'], [
            ...$values,
            'body' => '# Replies',
        ])->assertRedirect("/skills/{$skill->id}");

        $this->get("/skills/{$skill->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf('# Replies')));
    }

    public function test_an_unknown_skill_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/skills/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function skill(): SkillResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: '# Messages',
                ),
            ),
        );
    }
}
