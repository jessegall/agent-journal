<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use App\Http\Data\ReaderStateData;
use App\Http\Enums\StateTone;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\RecordCardData;
use Domain\Chat\Enums\RecordCardStatus;
use Domain\Projects\Models\Project;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The card of a project: its number and name.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ProjectCardData extends RecordCardData
{
    /**
     * The card of the project.
     */
    public static function fromProject(Project $project): self
    {
        $badge = ReaderStateData::from([
            'label' => __('projects.card.from_project.badge'),
            'tone' => StateTone::Good,
        ]);

        return new self(
            __('projects.card.from_project.label', ['number' => $project->number]),
            $project->name,
            Icon::Project,
            $badge,
            RecordCardStatus::Open,
            route('projects.show', $project->id),
        );
    }
}
