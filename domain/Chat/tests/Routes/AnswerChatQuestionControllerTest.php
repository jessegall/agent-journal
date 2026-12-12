<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\AnswerChatQuestionController;
use Domain\Chat\Listeners\WriteQuestionAnswer;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\QuestionsApi;
use PhpOption\None;

#[Tests(AnswerChatQuestionController::class)]
final class AnswerChatQuestionControllerTest extends EngineTestCase
{
    public function test_an_answer_closes_the_question_and_is_written_in_the_chat(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $this->dispatch(new CreateDriverRunCommand($actor->getKey(), "inbox:{$chat->id}", DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));
        $questions = $this->domain(QuestionsApi::class);

        $question = $questions->create(CreateQuestionData::from([
            'title' => 'Which database?',
            'context' => 'Postgres or SQLite.',
        ]));

        $this->from("/chats/{$chat->id}")
            ->post("/chats/{$chat->id}/questions/{$question->id}/answer", ['answer' => 'Postgres'])
            ->assertRedirect("/chats/{$chat->id}");

        $answered = $questions->findOrFail($question->id);
        $this->assertSame([QuestionStatus::Answered, 'Postgres'], [$answered->status, $answered->answer->get()]);
        $answerText = WriteQuestionAnswer::messageOf(new QuestionAnswered($question->id, $question->number, 'Postgres'));
        $this->assertDatabaseHas('messages', ['inbox_id' => $chat->id, 'body' => $answerText]);
    }
}
