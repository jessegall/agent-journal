<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Http\Pages\SkillsIndexPage;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\SkillsStore;
use Inertia\Testing\AssertableInertia;

#[Tests(SkillsIndexPage::class)]
final class SkillsIndexPageTest extends EngineTestCase
{
    public function test_the_skills_show_newest_number_first(): void
    {
        $this->skill();
        $newest = $this->skill();

        $this->get('/skills')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('skills/Index')
            ->where('frame.title', 'Skills')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function skill(): SkillResource
    {
        $this->actor();

        return $this->domain(SkillsStore::class)->create(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
        ]));
    }

    public function test_the_page_and_its_empty_state_offer_its_new_action(): void
    {
        $this->actor();

        $this->get(route('skills.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('frame.actions.primary.dialog', 'skills.create')
            ->where('frame.forms.0.url', route('skills.store')));
    }
}
