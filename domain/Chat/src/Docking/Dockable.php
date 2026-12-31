<?php

declare(strict_types=1);

namespace Domain\Chat\Docking;

use App\Engine\Records\RecordReference;
use Override;

/**
 * A record whose card shows in the chat at once, waiting for you or not.
 */
final readonly class Dockable implements Contracts\Dockable
{
    public function __construct(private RecordReference $record, private bool $isWaiting = false) {}

    #[Override]
    public function record(): RecordReference
    {
        return $this->record;
    }

    #[Override]
    public function isWaiting(): bool
    {
        return $this->isWaiting;
    }
}
