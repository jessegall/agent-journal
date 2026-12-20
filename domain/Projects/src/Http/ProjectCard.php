<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Projects\Data\ProjectCardData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\Project;

/**
 * The card of a project, read for all given projects at once.
 */
#[ReloadSignal(ProjectEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(Project::class, ProjectCardData::class, isOfferedForDock: true)]
final readonly class ProjectCard extends RecordCard {}
