<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Commands\RestoreProjectLeftover\RestoreProjectLeftoverCommand;
use Domain\Projects\Data\LeftoverBackupData;
use Domain\Projects\Events\ProjectLeftoverEvent;
use Domain\Projects\Http\Requests\ProjectDeletedRequest;
use Domain\Projects\Models\ProjectLeftover;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The deleted projects that kept a backup, found by the name or id they had, each restorable as a new project.
 *
 * @extends ListPageLayout<ProjectLeftover>
 */
#[TypeScript]
#[Route('/projects/deleted', 'projects.deleted')]
#[PageRequest(ProjectDeletedRequest::class)]
final class DeletedProjectsPage extends ListPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('projects.pages.deleted_projects.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(ProjectLeftover::query()->withBackups());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function resultReloadSignals(): array
    {
        return [ProjectLeftoverEvent::class];
    }

    /**
     * The deleted project with how many backups it kept and when its newest was made, and the restore of that backup.
     *
     * @param  ProjectLeftover  $record
     * @return ListPageItemData
     */
    #[Override]
    protected function itemOf(object $record): ListPageItemData
    {
        $label = __('projects.pages.deleted_projects.item', [
            'name' => $record->project_name,
            'number' => $record->project_number,
        ]);

        $line = self::backupLineOf($record);
        $restore = self::restoreActionOf($record);
        $item = ListPageItemData::of($record->id, $label, Icon::Project, $this->listHref())->withLine($line);

        return $item->withActions([$restore]);
    }

    /**
     * How many backups the deleted project kept, and when its newest was made.
     */
    private static function backupLineOf(ProjectLeftover $leftover): string
    {
        $backupCount = count($leftover->backups);

        foreach ($leftover->newestBackup() as $newest) {
            $time = self::timeOf($newest);

            return trans_choice('projects.pages.deleted_projects.backups', $backupCount, ['time' => $time]);
        }

        return trans_choice('projects.pages.deleted_projects.backups', $backupCount);
    }

    /**
     * Restoring the deleted project's newest backup as a new project, once its question is confirmed.
     */
    private static function restoreActionOf(ProjectLeftover $leftover): PageActionData
    {
        $label = __('projects.pages.deleted_projects.restore');
        $values = ['notice' => __('projects.pages.deleted_projects.restoring')];
        $restore = PageActionData::ofCommand($label, RestoreProjectLeftoverCommand::class, $leftover->id, $values);

        return $restore->withConfirm(__('projects.pages.deleted_projects.restore_question'));
    }

    /**
     * When the backup was made, as the list reads it.
     */
    private static function timeOf(LeftoverBackupData $backup): string
    {
        return $backup->madeAt->ago();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        $title = __('projects.pages.deleted_projects.empty_notice.title');
        $text = __('projects.pages.deleted_projects.empty_notice.text');

        return PageNoticeData::of(Icon::Project, $title, $text);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('projects.deleted');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('projects.title'), route('projects.index'))];
    }
}
