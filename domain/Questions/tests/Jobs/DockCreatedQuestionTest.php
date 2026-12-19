<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Chat\Enums\ChatEntryType;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsChatQuestions;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Jobs\DockCreatedQuestion;
use Inertia\Testing\AssertableInertia;

#[Tests(DockCreatedQuestion::class)]
final class DockCreatedQuestionTest extends EngineTestCase
{
    use SeedsChatQuestions;

    public function test_a_question_requested_from_a_chat_shows_there_as_its_card(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);

        $question = $this->question();

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.type', ChatEntryType::Card->value)
            ->where('entries.items.0.card.title', $question->title)
            ->where('entries.items.0.card.question.context', $question->context)
            ->where('entries.items.0.card.status', RecordCardStatus::Waiting->value)
            ->where('entries.items.0.card.body.owner', 'Questions')
            ->where(
                'entries.items.0.card.question.answerUrl',
                ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id),
            ));
    }

    public function test_a_question_that_is_deleted_leaves_a_plain_line(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);
        $question = $this->question();

        $this->dispatch(new DeleteQuestionCommand($question->id));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.type', ChatEntryType::Mark->value)
            ->where('entries.items.0.card', null));
    }

    public function test_a_question_shows_only_in_the_chat_of_its_agent(): void
    {
        $actor = $this->actor();

        $this->chatOf($actor);

        $this->question();

        $other = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$actor]);

        $this->get("/chats/{$other->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->has('entries.items', 0),
        );
    }

    public function test_a_question_requested_from_no_chat_shows_nowhere(): void
    {
        $actor = $this->actor();
        $other = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$actor]);

        $this->question();

        $this->get("/chats/{$other->id}")->assertInertia(
            fn (AssertableInertia $page) => $page->has('entries.items', 0),
        );
    }

    public function test_a_question_waits_as_a_card_only_in_the_chat_of_its_mark(): void
    {
        $actor = $this->actor();
        $chat = $this->chatOf($actor);
        $secondChat = $this->domain(InboxesApi::class)->create(label: 'Second', members: [$actor]);

        $this->question();

        $item = DockItem::query()->openIn($chat->id)->option()->get();

        $this->assertTrue($item->is_waiting);
        $this->assertSame(0, DockItem::query()->openIn($secondChat->id)->count());
    }

    public function test_a_question_of_no_chat_is_docked_nowhere(): void
    {
        $actor = $this->actor();
        $other = $this->domain(InboxesApi::class)->create(label: 'Other', members: [$actor]);

        $this->question();

        $this->get("/chats/{$other->id}")->assertInertia(fn (AssertableInertia $page) => $page->has('dock.items', 0));
    }
}
