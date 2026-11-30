<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Http\Pages\Page;

use App\Connections\Data\ProjectWindowData;
use App\Projects\Enums\ProjectWindowStatus;
use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Native\LayoutNativeData;
use App\Http\Components\Layout\LayoutPartData;
use App\Http\Components\Native\NativePage;

/**
 * The connected project's files as a tree: no project linked offers Link a local project, an offline machine says so
 * with a Retry that reads the page again with its open folders, and otherwise the tree part reads, waits and asks again
 * on its own.
 */
final readonly class ProjectsShow extends Page
{
    public function of(ProjectWindowData $project): DeclaredLayoutData
    {
        return match ($project->status) {
            ProjectWindowStatus::None => $this->boxOf(
                LayoutPartData::build()
                    ->asNotice()
                    ->key('none')
                    ->style('empty')
                    ->title('No project is linked')
                    ->finish(),
                LayoutPartData::build()
                    ->asAction()
                    ->key('link')
                    ->label('Link a local project')
                    ->action(LayoutActionData::build()->href($project->connectAddress)->finish())
                    ->style('bordered')
                    ->finish(),
            ),
            ProjectWindowStatus::Offline => $this->boxOf(LayoutPartData::build()
                ->asNotice()
                ->key('offline')
                ->style('retry')
                ->text("{$project->machineLabel} is not connected, so {$project->projectLabel} cannot be read.")
                ->finish()),
            default => NativePage::of('project', LayoutNativeData::build()
                ->component('connections/ProjectTreePart')
                ->props($project)
                ->finish()),
        };
    }

    private function boxOf(LayoutPartData ...$parts): DeclaredLayoutData
    {
        return DeclaredLayoutData::build()
            ->root(LayoutPartData::build()->asBox()->key('project')->style('stack')->children(...$parts)->finish())
            ->finish();
    }
}
