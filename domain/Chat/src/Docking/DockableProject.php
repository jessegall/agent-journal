<?php

declare(strict_types=1);

namespace Domain\Chat\Docking;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\Docking\Concerns\DocksAtOnce;
use Domain\Chat\Docking\Contracts\Dockable;
use Domain\Projects\Models\Project;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * A project as a card in a chat.
 */
#[RequiresOptionalDomain(ProjectsDomain::class)]
final readonly class DockableProject implements Dockable
{
    use DocksAtOnce;

    public function __construct(private string $projectId) {}

    #[Override]
    public function record(): RecordReference
    {
        return RecordReference::to(Project::class, $this->projectId);
    }

    #[Override]
    public function isWaiting(): bool
    {
        return false;
    }
}
