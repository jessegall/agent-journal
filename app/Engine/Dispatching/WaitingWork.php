<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

/**
 * The work that waits for one dispatcher, as read for one round.
 */
final readonly class WaitingWork
{
    /**
     * @param  string  $key
     * @param  int  $generation  the ownership of the engine that read it
     * @param  int  $revision  changes when the right to offer changes
     * @param  int  $offer  the number the next signal gets
     * @param  bool  $isEnabled
     * @param  bool  $isDue
     * @param  bool  $isForPerson
     * @param  bool  $hasOutstandingOffer
     * @param  int  $places  how many the receiver can still take
     */
    public function __construct(
        public string $key,
        public int $generation,
        public int $revision,
        public int $offer,
        public bool $isEnabled,
        public bool $isDue,
        public bool $isForPerson,
        public bool $hasOutstandingOffer,
        public int $places,
    ) {}

    /**
     * Whether the dispatcher may signal for this work.
     */
    public function allows(string $key): bool
    {
        return $this->key === $key
            && $this->isEnabled
            && $this->isDue
            && ! $this->hasOutstandingOffer
            && $this->places > 0;
    }
}
