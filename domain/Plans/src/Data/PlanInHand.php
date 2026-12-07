<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\States\Contracts\Work\HeldItem;
use Domain\Plans\Events\PlanProgressChanged;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;

/**
 * One plan an agent works on, with the newest counts of its tasks it received.
 */
final class PlanInHand extends Data implements HeldItem
{
    public function __construct(
        #[Ulid]
        public readonly string $planId,
        public int $number = 0,
        public int $hasFinished = 0,
        public int $total = 0,
        public int $countedAtMicroseconds = 0,
    ) {}

    public function heldId(): string
    {
        return $this->planId;
    }

    /**
     * Takes the counts the event gives, unless they are older than its own.
     */
    public function count(PlanProgressChanged $event): void
    {
        if ($this->isOlderCount($event)) {
            return;
        }

        $this->number = $event->planNumber;
        $this->hasFinished = $event->hasFinished;
        $this->total = $event->total;
        $this->countedAtMicroseconds = $event->countedAtMicroseconds;
    }

    private function isOlderCount(\Domain\Plans\Events\PlanProgressChanged $event): bool
    {
        return $event->countedAtMicroseconds < $this->countedAtMicroseconds;
    }
}
