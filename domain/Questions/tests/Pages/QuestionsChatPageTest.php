<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Tests\Support\OpenChatPage;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Http\Pages\QuestionsChatPage;
use Domain\Questions\Models\Question;
use Domain\Questions\Tests\Support\SeedsChatQuestions;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(QuestionsChatPage::class)]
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

        $address = route('chats.questions.show', [
            'inbox' => $chat->id,
            'record' => $question->id,
        ], absolute: false);

        $this->get(
            route('chats.questions', ['inbox' => $chat->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(QuestionsChatPage::class)->key)
            ->has('items.items', 1)
            ->where('items.items.0.key', $question->id)
            ->where('items.items.0.href', $address)
            ->where('items.items.0.group.key', QuestionStatus::Open->value)
            ->where('items.items.0.number', $question->number));

        $this->get(
            route('chats.questions', ['inbox' => $other->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 1)
            ->where('items.items.0.key', fn (string $key) => $key !== $question->id));
    }

    public function test_an_answered_question_stands_folded_below_the_open_ones(): void
    {
        $chat = $this->chatOf($this->actor());
        $answered = $this->question();
        $open = $this->question();

        $this->dispatch(new AnswerQuestionCommand($answered->id, AnswerQuestionData::new(answer: 'Postgres.')));

        $this->get(
            route('chats.questions', ['inbox' => $chat->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.items.0.key', $open->id)
            ->where('items.items.0.group.isFolded', false)
            ->where('items.items.0.hasEnded', false)
            ->where('items.items.1.key', $answered->id)
            ->where('items.items.1.group.isFolded', true)
            ->where('items.items.1.hasEnded', true)
            ->where('items.items.1.line', null));
    }

    public function test_the_panel_is_read_again_when_a_question_is_asked_in_the_chat_and_when_it_changes(): void
    {
        $chat = $this->chatOf($this->actor());
        $page = OpenChatPage::open($this, route('chats.questions', ['inbox' => $chat->id]));

        $this->assertContains('items', $page->readsFor($this->question(...)));

        $question = Question::query()->sole();
        $changed = new UpdateQuestionCommand($question->id, UpdateQuestionData::new(title: 'Which queue?'));

        $this->assertContains('items', $page->readsFor(fn (): mixed => $this->dispatch($changed)));
        $this->assertStringContainsString('Which queue?', json_encode($page->props['items'], JSON_THROW_ON_ERROR));
    }

    public function test_the_panel_is_empty_for_a_chat_without_questions(): void
    {
        $chat = $this->chatOf($this->actor());

        $this->get(
            route('chats.questions', ['inbox' => $chat->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 0));
    }
}
