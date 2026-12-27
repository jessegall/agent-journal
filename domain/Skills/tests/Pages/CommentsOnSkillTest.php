<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Comments\CommentsDomain;
use Domain\Skills\Http\Pages\SkillShowPage;
use Domain\Skills\Tests\Support\SeedsSkills;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(CommentsDomain::class)]
#[TestSubject(SkillShowPage::class)]
final class CommentsOnSkillTest extends EngineTestCase
{
    use SeedsSkills;

    public function test_the_comments_on_a_skill_are_a_panel_of_its_page(): void
    {
        $this->actor();

        $this->get(route('skills.show', $this->skill()->id))->assertInertia(
            fn (AssertableInertia $page) => $page->has('panels', 3),
        );
    }
}
