<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\ActorIds;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps who takes part in each chat during one request or job, so its many checks of access read them once.
 */
#[Scoped]
final class ChatMemberMemory
{
    /**
     * @var array<string, list<string>>
     */
    private array $members = [];

    public function __construct(private readonly InboxesApi $inboxes) {}

    /**
     * The ids of the actors taking part in the chat.
     *
     * @param  string  $chatId
     * @return list<string>
     */
    public function idsOf(string $chatId): array
    {
        return $this->members[$chatId] ??= $this->inboxes->findMembers(
            InboxMemberFilters::inInbox($chatId),
            new ActorIds(),
        );
    }

    /**
     * Forgets the members of the chat, after a change of them.
     */
    public function forget(string $chatId): void
    {
        unset($this->members[$chatId]);
    }
}
