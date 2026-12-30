<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use Domain\Questions\Http\Menus\QuestionChatMenuExtension;
use Domain\Questions\Tests\Support\SeedsChatQuestions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(QuestionChatMenuExtension::class)]
final class QuestionChatMenuExtensionTest extends EngineTestCase
{
    use OpensRecordMenus;
    use SeedsChatQuestions;

    public function test_a_question_put_in_a_chat_opens_that_chat_with_its_questions(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);
        $question = $this->question();

        $href = $this->openChatOf($question->id)['action']['page']['href'];

        $this->assertSame(route('chats.questions', ['inbox' => $chat->id]), $href);
    }

    public function test_a_question_put_outside_a_chat_offers_no_chat(): void
    {
        $this->actor();

        $question = $this->question();

        $this->assertNull($this->openChatOf($question->id));
    }

    /**
     * The Open chat item of the question's reader menu; none for a question asked outside a chat.
     *
     * @param  string  $questionId
     * @return array<string, mixed>|null
     */
    private function openChatOf(string $questionId): array|null
    {
        $groups = $this->menuOn($this->get("/questions/{$questionId}"))['groups'];
        $items = array_merge(...array_column($groups, 'items'));
        $label = __('questions.chat_menu_extension.open_chat');

        return array_find($items, static fn (array $item): bool => $item['label'] === $label);
    }
}
