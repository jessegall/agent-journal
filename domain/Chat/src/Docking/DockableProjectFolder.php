<?php

declare(strict_types=1);

namespace Domain\Chat\Docking;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Docking\Concerns\DocksAtOnce;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * An agent's folder in a project as a card in its chats.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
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
