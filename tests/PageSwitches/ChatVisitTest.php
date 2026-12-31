<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * One visit to a chat with a child agent, three boxes of messages between agents and a chat beside it.
 */
#[WalkerTest]
final class ChatVisitTest extends PageTestCase
{
    use CountsDatabaseQueries;
    use MakesPageRecords;

    /**
     * The most queries a visit asks for, also those the memory of the page answers. Only a new part of the page raises it:
     * the last two find the project the button Code opens.
     */
    private const int MOST_ASKED = 92;

    #[TimeLimit(seconds: 30, reason: 'Makes the records of a whole chat, with its agents at work.')]
    public function test_a_visit_asks_the_database_no_more_than_this_and_nothing_twice(): void
    {
        $this->openJournal('chats/{inbox}');

        $this->hasLocalAgent = true;
        $this->hasChatBeside = true;
        $this->made++;

        $chatId = $this->chat();

        for ($box = 0; $box < 3; $box++) {
            $this->made++;
            $this->conversationOfAgents($chatId);
        }

        $visit = fn () => $this->get("/chats/{$chatId}")->assertOk();

        // The first visit reads the messages, which the next one finds read.
        $visit();

        $asked = $this->questionsOf($visit);
        $sent = $this->sentBy($visit);

        $this->assertLessThanOrEqual(self::MOST_ASKED, count($asked), implode("\n", $asked));
        $this->assertSame([], array_values(array_diff_key($sent, array_unique($sent))));
    }

    /**
     * Each query the work sends to the database, with its values.
     *
     * @param  Closure(): mixed  $work
     * @return list<string>
     */
    private function sentBy(Closure $work): array
    {
        $sent = [];

        DB::listen(static function (QueryExecuted $query) use (&$sent): void {
            $sent[] = $query->toRawSql();
        });

        $work();

        return $sent;
    }
}
