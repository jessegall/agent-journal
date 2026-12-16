<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Questions\Http\Pages\QuestionsChatPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(QuestionsChatPage::class)]
final class QuestionsChatPageTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_the_panel_lists_the_questions_of_its_chat_and_not_of_another_chat(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);
        $question = $this->question();

        $other = $this->chatOf($actor);

        $this->question();

        $this->get(route('chats.questions', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.panel.openKey', QuestionsChatPage::key())
            ->has('items', 1)
            ->where('items.0.key', $question->id)
            ->where('items.0.href', route('questions.show', $question->id)));

        $this->get(route('chats.questions', ['inbox' => $other->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items', 1)
            ->where('items.0.key', fn (string $key) => $key !== $question->id));
    }

    public function test_the_panel_is_empty_for_a_chat_without_questions(): void
    {
        $chat = $this->chatOf($this->actor());

        $this->get(route('chats.questions', ['inbox' => $chat->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items', 0));
    }
}
