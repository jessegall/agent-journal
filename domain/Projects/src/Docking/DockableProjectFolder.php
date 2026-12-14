<?php

declare(strict_types=1);

namespace Domain\Projects\Docking;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Docking\Concerns\DocksAtOnce;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * An agent's folder in a project as a card in its chats.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockableProjectFolder implements Dockable
{
    use DocksAtOnce;

    public function __construct(private string $checkoutId) {}

    #[Override]
    public function record(): RecordReference
    {
        return RecordReference::to(ProjectCheckout::class, $this->checkoutId);
    }

    #[Override]
    public function isWaiting(): bool
    {
        return false;
    }
}
