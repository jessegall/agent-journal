<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Pages;

use Domain\Instructions\Http\Pages\InstructionCommentsPage;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(InstructionCommentsPage::class)]
final class InstructionCommentsPageTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_a_comment_stands_beside_the_instruction(): void
    {
        $href = route('instructions.comments', $this->instruction()->id);

        $this->from($href)->post($this->get($href)->inertiaProps('comments.sendHref'), ['text' => 'Which tag?']);

        $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('comments.comments.0.text', 'Which tag?'));
    }
}
