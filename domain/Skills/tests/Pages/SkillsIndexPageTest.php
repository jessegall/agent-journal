<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Http\Pages\SkillsIndexPage;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\SkillsDomain;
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
        return $this->domain(SkillsDomain::class)->create($this->actor(), new CreateSkillData('Messages', 'Read before answering messages.', '# Messages'));
    }
}
