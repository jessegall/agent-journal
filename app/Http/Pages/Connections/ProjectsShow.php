<?php

declare(strict_types=1);

namespace App\Http\Pages\Connections;

use App\Connections\Data\ProjectWindowData;
use App\Http\Components\Action\Enums\ActionStyle;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Component\Component;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\Native\NativePage;
use App\Http\Components\Notice\Enums\NoticeStyle;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Pages\Connections\Partials\ProjectTreePart;
use App\Http\Pages\Page;
use App\Projects\Enums\ProjectWindowStatus;

/**
 * The connected project's files as a tree: no project linked offers Link a local project, an offline machine says so
 * with a Retry that reads the page again with its open folders, and otherwise the tree part reads, waits and asks again
 * on its own.
 */
final readonly class ProjectsShow extends Page
{
    public function of(ProjectWindowData $project): LayoutTree
    {
        return match ($project->status) {
            ProjectWindowStatus::None => $this->boxOf(
                LayoutNotice::build()
                    ->key('none')
                    ->style(NoticeStyle::Empty)
                    ->title('No project is linked')
                    ->finish(),
                LayoutAction::build()
                    ->key('link')
                    ->label('Link a local project')
                    ->action(LayoutActionData::build()->href($project->connectAddress)->finish())
                    ->style(ActionStyle::Bordered)
                    ->finish(),
            ),
            ProjectWindowStatus::Offline => $this->boxOf(LayoutNotice::build()
                ->key('offline')
                ->style(NoticeStyle::Retry)
                ->title("{$project->machineLabel} is not connected, so {$project->projectLabel} cannot be read.")
                ->finish()),
            default => NativePage::of('project', ProjectTreePart::from([
                'key' => 'project-tree-part',
                'props' => $project,
            ])),
        };
    }

    private function boxOf(Component ...$parts): LayoutTree
    {
        return LayoutTree::build()
            ->root(LayoutBox::build()->key('project')->style(BoxStyle::Stack)->children(...$parts)->finish())
            ->finish();
    }
}
