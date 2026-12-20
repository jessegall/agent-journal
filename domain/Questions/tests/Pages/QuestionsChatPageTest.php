<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use App\Http\Live\LiveGroup;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Http\Pages\QuestionsChatPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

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

        $this->get(
            route('chats.questions', ['inbox' => $chat->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.panel.openKey', ChildScreen::of(QuestionsChatPage::class)->key)
            ->has('items', 1)
            ->where('items.0.key', $question->id)
            ->where('items.0.href', route('questions.show', $question->id)));

        $this->get(
            route('chats.questions', ['inbox' => $other->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items', 1)
            ->where('items.0.key', fn (string $key) => $key !== $question->id));
    }

    public function test_the_panel_is_read_again_when_a_question_changes(): void
    {
        $chat = $this->chatOf($this->actor());
        $page = $this->get(route('chats.questions', ['inbox' => $chat->id]))->viewData('page');

        $listeners = json_encode($page['liveProps']['items'], JSON_THROW_ON_ERROR);

        $this->assertStringContainsString(LiveGroup::nameOf(QuestionEvent::class), $listeners);
    }

    public function test_the_panel_is_empty_for_a_chat_without_questions(): void
    {
        $chat = $this->chatOf($this->actor());

        $this->get(
            route('chats.questions', ['inbox' => $chat->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items', 0));
    }
}
