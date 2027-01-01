<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\Contracts\OneStackEvent;
use Override;

/**
 * An actor counted a box; only its own states act on it, and its root state then yields the messages.
 */
final readonly class BoxCounted implements BoxEvent, OneStackEvent
{
    /**
     * @param  string  $actorId
     * @param  list<BusMessage>  $yields
     * @param  bool  $isRepeated  whether the root state raises the same event again each time
     * @param  bool  $runsBatch  whether the root state yields its messages as commands that run at once
     * @param  bool  $isWalked
     */
    public function __construct(
        public string $actorId,
        public array $yields = [],
        public bool $isRepeated = false,
        public bool $runsBatch = false,
        public bool $isWalked = false,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function walked(): static
    {
        return new self($this->actorId, $this->yields, $this->isRepeated, $this->runsBatch, isWalked: true);
    }
}
