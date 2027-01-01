<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Domains\PageMemory;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads the terminal chats of an agent or of several inboxes, once for all parts of a page that show something of them.
 */
#[Scoped]
final readonly class KnownTerminalChats
{
    public function __construct(private PageMemory $page) {}

    /**
     * The terminal chats of the agent, the newest first.
     *
     * @param  string  $actorId
     * @return Collection<int, TerminalChat>
     */
    public function ofAgent(string $actorId): Collection
    {
        $chats = TerminalChat::query()->forAgent($actorId)->latest('id');

        return $this->page->remember("terminal-chats:{$actorId}", static fn (): Collection => $chats->get()->toBase());
    }

    /**
     * The terminal chats in the inboxes.
     *
     * @param  list<string>  $inboxIds
     * @return Collection<int, TerminalChat>
     */
    public function inInboxes(array $inboxIds): Collection
    {
        $found = $this->page->rememberEach(
            'terminal-chats',
            $inboxIds,
            static fn (array $unreadIds): array => TerminalChat::query()->inInboxes($unreadIds)->get()->toBase()
                ->groupBy('inbox_id')
                ->all(),
        );

        return new Collection($found)->flatten(1)->values();
    }
}
