<?php

declare(strict_types=1);

namespace Domain\Tasks\Docking;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Docking\Concerns\DocksAtOnce;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Tasks\Models\Task;
use Override;

/**
 * A task as a card in a chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockableTask implements Dockable
{
    use DocksAtOnce;

    public function __construct(private string $taskId) {}

    #[Override]
    public function record(): RecordReference
    {
        return RecordReference::to(Task::class, $this->taskId);
    }

    #[Override]
    public function isWaiting(): bool
    {
        return false;
    }
}
