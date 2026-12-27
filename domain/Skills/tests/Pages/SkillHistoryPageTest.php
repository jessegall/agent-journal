<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use Domain\Skills\Http\Pages\SkillHistoryPage;
use Domain\Skills\Tests\Support\SeedsSkills;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillHistoryPage::class)]
final class SkillHistoryPageTest extends EngineTestCase
{
    use SeedsSkills;

    public function test_the_newest_version_stands_first(): void
    {
        $this->actor();

        $skill = $this->skill();

        $this->writeLater($skill, 'Second text.');

        $this->get(route('skills.history', $skill->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('versions', 2)
            ->where('versions.0.detail', __('core.editor.now'))
            ->where('versions.1.href', route('skills.revision', [
                'skill' => $skill->id,
                'revision' => 1,
            ])));
    }
}
