<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateQuestionReply\CreateQuestionReplyHandler;
use Domain\Chat\Http\Controllers\ReplyChatQuestionController;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\QuestionsStore;

#[Tests(ReplyChatQuestionController::class)]
final class ReplyChatQuestionControllerTest extends EngineTestCase
{
    public function test_an_reply_closes_the_question_and_is_written_in_the_chat(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(new CreateInboxData('Talk'), [$actor]);
        $this->dispatch(new CreateDriverRunCommand($actor->getKey(), "inbox:{$chat->id}", DriverRun::hashOf('token'), driver: StreamJsonDriver::class));
        $questions = $this->domain(QuestionsStore::class);
        $question = $questions->create($actor, new CreateQuestionData('Which database?', 'Postgres or SQLite.'));

        $this->from("/chats/{$chat->id}")
            ->post("/chats/{$chat->id}/questions/{$question->id}/answer", ['answer' => 'Postgres'])
            ->assertRedirect("/chats/{$chat->id}");

        $replied = $questions->findOrFail($question->id);
        $this->assertSame([QuestionStatus::Answered, 'Postgres'], [$replied->status, $replied->answer->get()]);
        $replyText = CreateQuestionReplyHandler::replyTextOf($question->number, 'Postgres');
        $this->assertDatabaseHas('messages', ['inbox_id' => $chat->id, 'body' => $replyText]);
    }
}
