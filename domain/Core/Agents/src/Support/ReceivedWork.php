<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\KeptWork;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what a turn counts for once messages reach it.
 */
#[Scoped]
final readonly class ReceivedWork
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The inbox of the messages, and everything their writers worked for.
     *
     * @param  string  $inboxId
     * @param  list<string>  $messageIds
     * @return list<string>
     */
    public function subjectsOf(string $inboxId, array $messageIds): array
    {
        $filters = MessageFilters::inInbox($inboxId)->only($messageIds);

        return [InboxSubject::of($inboxId), ...$this->inboxes->findMessages($filters, new KeptWork())];
    }
}
