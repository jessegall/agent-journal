<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the inbox of a chat with its members, by which the chat says who may read what.
 */
#[Scoped]
final readonly class ChatInboxReader
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * The inbox with its members; none when it is gone.
     *
     * @param  string  $inboxId
     * @return Option<InboxContract>
     */
    public function findById(string $inboxId): Option
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);

        return $this->inboxes->findFirst($filters);
    }
}
