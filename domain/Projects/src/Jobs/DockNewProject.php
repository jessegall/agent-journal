<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\DocksNewRecord;
use Domain\Projects\Models\Project;
use Override;

/**
 * Offers a new project to the dock of its maker's chat.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewProject implements Job
{
    use DocksNewRecord;

    public function __construct(public string $projectId) {}

    /**
     * The new project.
     */
    #[Override]
    protected function record(): RecordReference
    {
        return RecordReference::to(Project::class, $this->projectId);
    }
}
