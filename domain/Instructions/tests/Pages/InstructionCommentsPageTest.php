<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Comments\CommentsDomain;
use Domain\Instructions\Http\Pages\InstructionCommentsPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(CommentsDomain::class)]
#[TestSubject(InstructionCommentsPage::class)]
final class InstructionCommentsPageTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_a_comment_stands_beside_the_instruction(): void
    {
        $instruction = $this->instruction();
        $href = route('instructions.comments', $instruction->id);

        $this->get(route('instructions.show', $instruction->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('panels', 3)
            ->where('panels.1.key', 'comments'));

        $this->from($href)->post($this->get($href)->inertiaProps('comments.sendHref'), ['text' => 'Which tag?']);

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('comments.comments.0.text', 'Which tag?'));
    }
}
