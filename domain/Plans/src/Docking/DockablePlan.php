<?php

declare(strict_types=1);

namespace Domain\Plans\Docking;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Docking\Concerns\DocksAtOnce;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Plans\Models\Plan;
use Override;

/**
 * A plan as a card in a chat.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockablePlan implements Dockable
{
    use DocksAtOnce;

    public function __construct(private string $planId) {}

    #[Override]
    public function record(): RecordReference
    {
        return RecordReference::to(Plan::class, $this->planId);
    }

    #[Override]
    public function isWaiting(): bool
    {
        return false;
    }
}
