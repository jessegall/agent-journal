<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Domain\Questions\QuestionsApi;
use Domain\Questions\Resources\QuestionResource;

/**
 * Seeds a chat and the questions asked in it.
 */
trait SeedsChatQuestions
{
    /**
     * A chat the actor works in, so a question the actor asks shows there.
     */
    private function chatOf(Actor $actor): InboxContract
    {
        $chat = $this->domain(Inboxes::class)->create(label: 'Talk', members: [$actor]);

        $this->workInRun($actor, $chat->id);

        return $chat;
    }

    /**
     * A question of the acting actor.
     */
    private function question(): QuestionResource
    {
        return $this->domain(QuestionsApi::class)->create(title: 'Which database?', context: 'Postgres or SQLite.');
    }
}
