<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use Domain\Skills\Http\Pages\SkillCommentsPage;
use Domain\Skills\Tests\Support\SeedsSkills;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillCommentsPage::class)]
final class SkillCommentsPageTest extends EngineTestCase
{
    use SeedsSkills;

    public function test_a_comment_stands_beside_the_skill(): void
    {
        $this->actor();

        $href = route('skills.comments', $this->skill()->id);

        $this->from($href)->post($this->get($href)->inertiaProps('comments.sendHref'), ['text' => 'Which tag?']);

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('comments.comments.0.text', 'Which tag?'));
    }
}
