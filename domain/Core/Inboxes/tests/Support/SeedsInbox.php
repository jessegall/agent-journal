<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Makes an inbox for a test, with the members it names.
 */
trait SeedsInbox
{
    /**
     * A new inbox with the actors as its members.
     */
    protected function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesApi::class)->create(label: 'Team', members: $members);
    }

    /**
     * Fills an empty inbox with messages of the writer, straight in the table, as none of what follows a message counts.
     */
    #[WritesRecords('Sending many messages one by one passes the time limit of a test.')]
    protected function fillInbox(string $inboxId, Actor $writer, int $count): void
    {
        $messages = array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'inbox_id' => $inboxId,
            'actor_id' => $writer->actorId(),
            'number' => $number,
            'body' => "Message {$number}",
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        DB::table('messages')->insert($messages);
    }
}
