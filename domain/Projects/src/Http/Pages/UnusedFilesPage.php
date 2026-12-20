<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DeletionData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\Route;
use App\Http\Support\AgentFilesDialog;
use Domain\Projects\Commands\DeleteUnusedVolumes\DeleteUnusedVolumesCommand;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Events\VolumeEvent;
use Domain\Projects\Http\Filters\UnusedFilesFilter;
use Domain\Projects\Http\Resolvers\DeletedAgentFilesResolver;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Models\UnusedVolume;
use Illuminate\Database\Eloquent\Collection;
use Inertia\OptionalProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The volumes no project uses, as the last inspection found them, which can be deleted all at once; the files of a
 * deleted agent are deleted one by one, after showing what is in them.
 *
 * @extends ListPageLayout<UnusedVolume>
 */
#[TypeScript]
#[Route('/projects/unused-files', 'projects.unused-files')]
final class UnusedFilesPage extends ListPageLayout
{
    /**
     * What would be lost with the files of the deleted agent whose Delete opened, read only then.
     */
    #[DataResolver(DeletedAgentFilesResolver::class)]
    public OptionalProp|DeletionData $deletion;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('projects.pages.unused_files.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListSource
    {
        return new ListQuery(UnusedVolume::query()->notDeleted()->byName());
    }

    /**
     * The items with the projects their labels name, read at once for the whole page.
     *
     * @param  list<UnusedVolume>  $records
     * @return list<ListPageItemData>
     */
    #[Override]
    protected function itemsOf(array $records): array
    {
        new Collection($records)->load('project.storages');

        return parent::itemsOf($records);
    }

    /**
     * The deleted projects whose volumes and folder access are still being cleaned up, each by the name and number it had.
     */
    #[Override]
    protected function note(): Option
    {
        $leftovers = ProjectLeftover::query()->uncleaned()->get()->map(self::nameOf(...))->all();

        if ($leftovers === []) {
            return None::create();
        }

        return new Some(__('projects.pages.unused_files.leftovers', ['projects' => implode(', ', $leftovers)]));
    }

    /**
     * The name and number the deleted project had.
     */
    private static function nameOf(ProjectLeftover $leftover): string
    {
        return __('projects.pages.unused_files.leftover', [
            'name' => $leftover->project_name,
            'number' => $leftover->project_number,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): Option
    {
        return new Some(UnusedFilesFilter::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::File,
            'title' => __('projects.pages.unused_files.empty_notice.title'),
            'text' => __('projects.pages.unused_files.empty_notice.text'),
        ]);
    }

    /**
     * A dialog for the files of each deleted agent.
     */
    #[Override]
    protected function dialogs(): array
    {
        $dialogs = [];

        foreach (UnusedVolume::query()->notDeleted()->get() as $volume) {
            foreach ($volume->scratch_volume_id as $scratchVolumeId) {
                $dialogs[] = AgentFilesDialog::of($scratchVolumeId);
            }
        }

        return $dialogs;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function actions(): PageActionSetData
    {
        return PageActionSetData::onlyMenu([self::inspectionAction()]);
    }

    /**
     * Looks again for files that nothing uses.
     */
    private static function inspectionAction(): PageActionData
    {
        $address = ReaderActionAddress::withoutRecord(StartInstallationInspectionCommand::class, [
            'notice' => __('projects.pages.unused_files.checking'),
        ]);

        return PageActionData::post(__('projects.pages.unused_files.check'), $address);
    }

    /**
     * Delete unused files, which needs a confirmation, while the last check found volumes it can delete.
     */
    #[Override]
    protected function pendingAction(): Option
    {
        if (! UnusedVolume::query()->withoutAgentFiles()->exists()) {
            return None::create();
        }

        $address = ReaderActionAddress::withoutRecord(DeleteUnusedVolumesCommand::class, [
            'notice' => __('projects.pages.unused_files.deleted'),
        ]);

        $deleteAll = PageActionData::post(__('projects.pages.unused_files.delete_all'), $address)
            ->withConfirm(__('projects.pages.unused_files.delete_all_question'))
            ->asDangerous();

        return new Some($deleteAll);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function pendingActionReloadSignals(): array
    {
        return [VolumeEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('projects.unused-files');
    }

    /**
     * The card that looks again for files that nothing uses.
     */
    #[Override]
    protected function ways(): array
    {
        return [WayData::of(Icon::File, self::inspectionAction(), __('projects.pages.unused_files.way_line'))];
    }
}
