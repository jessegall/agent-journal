<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Support\SafeMarkdown;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Http\Pages\SkillShowPage;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\SkillsApi;
use Inertia\Testing\AssertableInertia;

#[Tests(SkillShowPage::class)]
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
            ->where('reader.state.label', 'Optional')
            ->where('reader.fields.0.value', trans_choice('skills.from_skill.agents', 0, ['count' => 0]))
            ->where('reader.bodyHtml', SafeMarkdown::htmlOf('# Messages'))
            ->where('reader.menu.groups.1.items.0.label', 'Make required'));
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

        return $this->domain(SkillsApi::class)->create(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
        ]));
    }
}
