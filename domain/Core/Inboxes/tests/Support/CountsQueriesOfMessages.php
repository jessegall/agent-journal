<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\DB;
use Tests\Support\EngineTestCase;

/**
 * Checks how many queries a message takes.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait CountsQueriesOfMessages
{
    use SeedsInbox;

    /**
     * Checks how many queries a second message takes in a chat of the actors.
     */
    private function assertQueriesOfSend(int $expected, Actor ...$members): void
    {
        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->openInbox('Talk', array_values($members))->id;

        $inboxes->send($inboxId, 'Good morning');

        $queries = $this->queriesOf(static fn () => $inboxes->send($inboxId, 'How are you today?'));

        $this->assertCount($expected, $queries, implode("\n", $queries));
    }

    /**
     * The queries the work runs.
     *
     * @param  callable(): mixed  $work
     * @return list<string>
     */
    private function queriesOf(callable $work): array
    {
        DB::flushQueryLog();

        DB::enableQueryLog();

        $work();

        DB::disableQueryLog();

        return array_column(DB::getQueryLog(), 'query');
    }
}
