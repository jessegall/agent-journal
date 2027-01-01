<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\HeldToTalk;
use App\Engine\States\Contracts\KnownFrameReader;

/**
 * Reads whose words from outside stay closed to the acting actor: those of a chat it is not held for.
 */
final readonly class OutsideWordsReader
{
    public function __construct(
        private ActorOriginReader $origins,
        private ActorNameReader $names,
        private CurrentActor $current,
        private KnownFrameReader $frames,
        private UserReader $users,
    ) {}

    /**
     * Who wrote words that stay closed, as the actor reads it instead of them; none for words it may read.
     *
     * @param  string  $writerId
     * @param  string  $chatId  the id of the record the words stand in
     * @return Option<string>
     */
    public function closedWriterOf(string $writerId, string $chatId): Option
    {
        return Option::fromArraysValue($this->closedWritersOf([$writerId], $chatId), $writerId);
    }

    /**
     * The writers whose words in the record stay closed, each as the actor reads it instead of them. A user reads all.
     *
     * @param  list<string>  $writerIds
     * @param  string  $chatId  the id of the record the words stand in
     * @return array<string, string>
     */
    public function closedWritersOf(array $writerIds, string $chatId): array
    {
        $origins = $this->origins->originsOf($writerIds);

        if ($origins === [] || $this->isActingUser() || $this->isHeldFor($chatId)) {
            return [];
        }

        $names = $this->names->namesOrGone(array_keys($origins));
        $labels = [];

        foreach ($origins as $writerId => $origin) {
            $labels[$writerId] = __('core.prompts.outsider', [
                'name' => $names[$writerId],
                'journal' => $origin->journalName,
            ]);
        }

        return $labels;
    }

    /**
     * Whether a user acts, whom nothing holds.
     */
    private function isActingUser(): bool
    {
        return $this->users->among([$this->current->actor()->actorId()]) !== [];
    }

    /**
     * Whether the acting actor is held for words from outside in the record.
     */
    private function isHeldFor(string $chatId): bool
    {
        $states = $this->frames->statesLike($this->current->actor(), HeldToTalk::class);

        return array_any(
            $states,
            static fn (object $state): bool => $state instanceof HeldToTalk && $state->holdsWordsOf($chatId),
        );
    }
}
