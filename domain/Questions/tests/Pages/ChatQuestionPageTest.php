<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use Domain\Questions\Http\Pages\ChatQuestionPage;
use Domain\Questions\Tests\Support\SeedsChatQuestions;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatQuestionPage::class)]
final class ChatQuestionPageTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_a_question_opens_in_the_panel_with_the_field_that_answers_it(): void
    {
        $chat = $this->chatOf($this->actor());
        $question = $this->question();

        $uri = route('chats.questions.show', [
            'inbox' => $chat->id,
            'record' => $question->id,
        ]);

        $this->get($uri)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.component.path', 'components/panel/ChatQuestionPanel')
            ->where('panel.backHref', route('chats.questions', ['inbox' => $chat->id]))
            ->where('record.title', $question->title)
            ->has('record.state')
            ->where('question.context', 'Postgres or SQLite.')
            ->where('question.isOpen', true));
    }
}
