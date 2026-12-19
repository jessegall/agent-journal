<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Projects\Data\ProjectCardData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;
use Override;

/**
 * The card of a project, read for all given projects at once.
 */
#[ReloadSignal(ProjectEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ProjectCard extends RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return Project::class;
    }

    #[Override]
    public static function isOfferedForDock(): bool
    {
        return true;
    }

    #[Override]
    protected function cardDataClass(): string
    {
        return ProjectCardData::class;
    }
}
