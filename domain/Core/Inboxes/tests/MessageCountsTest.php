<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests;

use App\Engine\Domains\ChronologicalPosition;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageCounts;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(MessageCounts::class)]
final class MessageCountsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsInbox;

    public function test_each_selection_is_counted_up_to_the_limit_in_one_query(): void
    {
        $user = $this->actor();
        $inboxId = $this->openInbox('Long', $user)->id;
        $otherId = $this->openInbox('Short', $user)->id;

        $this->fillInbox($inboxId, $user, 12);
        $this->fillInbox($otherId, $user, 3);

        $inboxes = $this->domain(InboxesApi::class);
        $long = $inboxes->findMessages(MessageFilters::inInbox($inboxId), new MessageHeaders())->values();
        $short = $inboxes->findMessages(MessageFilters::inInbox($otherId), new MessageHeaders())->values();

        $format = new MessageCounts([
            'start' => MessageFilters::inInbox($inboxId)->before(self::positionOf($long[2])),
            'rest' => MessageFilters::inInbox($inboxId)->from(self::positionOf($long[2])),
            'other' => MessageFilters::inInbox($otherId)->from(self::positionOf($short[1])),
            'nothing' => MessageFilters::inInbox($otherId)->after(self::positionOf($short[2])),
        ], 9);

        $counts = [];

        $queries = $this->queriesOn('messages', static function () use ($inboxes, $format, &$counts): void {
            $counts = $inboxes->findMessages(MessageFilters::all(), $format)->all();
        });

        ksort($counts);

        $this->assertSame([
            'other' => 2,
            'rest' => 9,
            'start' => 2,
        ], $counts);

        $this->assertCount(1, $queries);
    }

    private static function positionOf(MessageHeader $message): ChronologicalPosition
    {
        return ChronologicalPosition::at($message->createdAt, $message->id);
    }
}
