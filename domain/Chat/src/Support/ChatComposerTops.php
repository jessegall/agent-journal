<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\Journal;
use Domain\Chat\Contracts\ChatComposerTopSource;
use Domain\Chat\Data\ChatComposerTopData;

/**
 * What the domains show above the message box of a chat.
 */
final readonly class ChatComposerTops
{
    public function __construct(private Journal $journal) {}

    /**
     * All that stands above the message box of the chat.
     *
     * @param  string  $inboxId
     * @return list<ChatComposerTopData>
     */
    public function of(string $inboxId): array
    {
        $tops = [];

        foreach ($this->sources() as $source) {
            foreach ($source->topOf($inboxId) as $top) {
                $tops[] = $top;
            }
        }

        return $tops;
    }

    /**
     * Why a message of a sender who saw only this may not go yet.
     *
     * @param  string  $inboxId
     * @param  list<string>  $seen
     * @return list<string>
     */
    public function refusalsFor(string $inboxId, array $seen): array
    {
        $refusals = [];

        foreach ($this->sources() as $source) {
            foreach ($source->refusalFor($inboxId, $seen) as $refusal) {
                $refusals[] = $refusal;
            }
        }

        return $refusals;
    }

    /**
     * The event groups after which they are read again.
     *
     * @return list<class-string>
     */
    public function events(): array
    {
        $events = [];

        foreach ($this->sources() as $source) {
            array_push($events, ...$source->events());
        }

        return $events;
    }

    /**
     * What the domains that are switched on give.
     *
     * @return iterable<ChatComposerTopSource>
     */
    private function sources(): iterable
    {
        return $this->journal->extensions()->implementing(ChatComposerTopSource::class)->make();
    }
}
