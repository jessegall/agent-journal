<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use Domain\Skills\Http\Pages\SkillDetailsPage;
use Domain\Skills\Tests\Support\SeedsSkills;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillDetailsPage::class)]
final class SkillDetailsPageTest extends EngineTestCase
{
    use SeedsSkills;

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
}
