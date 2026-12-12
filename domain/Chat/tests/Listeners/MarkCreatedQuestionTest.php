<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\MarkCreatedQuestion;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\QuestionsApi;
use Inertia\Testing\AssertableInertia;
use PhpOption\None;

#[Tests(MarkCreatedQuestion::class)]
final class MarkCreatedQuestionTest extends EngineTestCase
{
    public function test_a_question_requested_from_a_chat_shows_there_as_its_card(): void
    {
        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $this->dispatch(new CreateDriverRunCommand($actor->getKey(), "inbox:{$chat->id}", DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));

        $question = $this->domain(QuestionsApi::class)->create(CreateQuestionData::from([
            'title' => 'Which database?',
            'context' => 'Postgres or SQLite.',
        ]));

        $this->get("/chats/{$chat->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.0.type', 'question')
            ->where('entries.0.question.number', $question->number)
            ->where('entries.0.question.title', 'Which database?')
            ->where('entries.0.question.isOpen', true));
    }

    public function test_a_question_requested_from_no_chat_shows_nowhere(): void
    {
        $this->actor();

        $this->domain(QuestionsApi::class)->create(CreateQuestionData::from([
            'title' => 'Which database?',
            'context' => 'Postgres or SQLite.',
        ]));

        $this->assertDatabaseCount('chat_marks', 0);
    }
}
