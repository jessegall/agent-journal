<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ArgumentReader;
use Domain\Core\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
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
        return $this->openInbox('Team', $members);
    }

    /**
     * A new inbox with this label and the actors as its members.
     *
     * @param  string  $label
     * @param  Actor|list<Actor>  ...$members
     * @return InboxResource
     */
    protected function openInbox(string $label, Actor|array ...$members): InboxResource
    {
        $actors = ArgumentReader::itemsOf($members);
        $memberIds = array_map(static fn (Actor $member): string => $member->actorId(), $actors);

        return $this->dispatch(new CreateInboxCommand(CreateInboxData::new($label), $memberIds));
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

        $readerIds = DB::table('inbox_members')
            ->where('inbox_id', $inboxId)
            ->whereNot('actor_id', $writer->actorId())
            ->pluck('actor_id');

        foreach ($readerIds as $readerId) {
            DB::table('awaited_readers')->insert(array_map(static fn (array $message): array => [
                'id' => strtolower((string) Str::ulid()),
                'message_id' => $message['id'],
                'inbox_id' => $inboxId,
                'actor_id' => $readerId,
                'created_at' => $message['created_at'],
            ], $messages));
        }
    }
}
