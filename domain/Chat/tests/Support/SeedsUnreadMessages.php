<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Fills a chat with messages nobody read yet, more than a test has time to send.
 */
trait SeedsUnreadMessages
{
    /**
     * Writes as many messages in the chat, which the reader has not read.
     */
    #[WritesRecords('more messages than a query may give, which take long to send one by one')]
    private function writeUnread(string $inboxId, Actor $writer, Actor $reader, int $count): void
    {
        $messages = array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'inbox_id' => $inboxId,
            'actor_id' => $writer->actorId(),
            'number' => $number,
            'body' => "Line {$number}",
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        $waiting = array_map(static fn (array $message): array => [
            'id' => strtolower((string) Str::ulid()),
            'message_id' => $message['id'],
            'inbox_id' => $inboxId,
            'actor_id' => $reader->actorId(),
            'created_at' => now(),
        ], $messages);

        DB::table('messages')->insert($messages);
        DB::table('awaited_readers')->insert($waiting);
    }
}
