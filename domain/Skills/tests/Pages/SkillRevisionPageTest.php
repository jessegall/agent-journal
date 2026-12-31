<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use Domain\Skills\Http\Pages\SkillRevisionPage;
use Domain\Skills\Tests\Support\SeedsSkills;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillRevisionPage::class)]
final class SkillRevisionPageTest extends EngineTestCase
{
    use SeedsSkills;

    public function test_an_earlier_version_is_only_read_and_can_be_restored(): void
    {
        $this->actor();

        $skill = $this->skill();

        $this->writeLater($skill, 'Second text.');

        $href = route('skills.revision', [
            'skill' => $skill->id,
            'revision' => 1,
        ]);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.body', self::FIRST_BODY)
            ->where('textAddress.saveHref', null));

        $this->from($href)
            ->post($page->inertiaProps('text.primaryAction.href'))
            ->assertRedirect(route('skills.show', $skill->id));
    }
}
