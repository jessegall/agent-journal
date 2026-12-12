<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\QuestionsApi;
use Domain\Questions\Resources\QuestionResource;
use PhpOption\None;

/**
 * Seeds a chat and the questions asked in it.
 */
trait SeedsChatQuestions
{
    /**
     * A chat the actor works in, so a question the actor asks shows there.
     */
    private function chatOf(Actor $actor): InboxResource
    {
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $this->dispatch(new CreateDriverRunCommand($actor->getKey(), "inbox:{$chat->id}", DriverRun::hashOf('token'), driver: StreamJsonDriver::class, workingFolder: None::create()));

        return $chat;
    }

    /**
     * A question of the acting actor.
     */
    private function question(): QuestionResource
    {
        return $this->domain(QuestionsApi::class)->create(CreateQuestionData::from([
            'title' => 'Which database?',
            'context' => 'Postgres or SQLite.',
        ]));
    }
}
