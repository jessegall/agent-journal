<?php

declare(strict_types=1);

namespace Domain\Chat\Docking;

use App\Engine\Records\RecordReference;
use App\Engine\Shell\Models\Process;
use Domain\Chat\Docking\Contracts\Dockable;
use Override;

/**
 * A command running in the background as a card in its chat.
 */
final readonly class DockableProcess implements Dockable
{
    public function __construct(private string $processId) {}

    #[Override]
    public function record(): RecordReference
    {
        return RecordReference::to(Process::class, $this->processId);
    }

    #[Override]
    public function isWaiting(): bool
    {
        return false;
    }
}
