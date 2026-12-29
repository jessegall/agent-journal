<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

/**
 * Checks how many queries a message takes, also those that are answered from memory.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait CountsQueriesOfMessages
{
    use CountsDatabaseQueries;
    use SeedsInbox;

    /**
     * Checks how many queries a second message takes in a chat of the actors.
     */
    private function assertQueriesOfSend(int $expected, Actor ...$members): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->openInbox('Talk', array_values($members))->id;

        $inboxes->send($inboxId, 'Good morning');

        $queries = $this->questionsOf(static fn () => $inboxes->send($inboxId, 'How are you today?'));

        $this->assertCount($expected, $queries, implode("\n", $queries));
    }
}
