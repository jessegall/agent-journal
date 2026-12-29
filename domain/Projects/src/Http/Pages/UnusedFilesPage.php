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
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\Dialog;
use App\Http\Data\ListPageItemData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\WayData;
use App\Http\Dialogs\AgentFilesDialog;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Commands\DeleteUnusedVolumes\DeleteUnusedVolumesCommand;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Data\EarlierInstallListItemData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Events\ProjectLeftoverEvent;
use Domain\Projects\Events\VolumeEvent;
use Domain\Projects\Http\Filters\UnusedFilesFilter;
use Domain\Projects\Http\Requests\ProjectUnusedFilesRequest;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Models\UnusedVolume;
use Domain\Projects\Support\KeptCopyReader;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The volumes no project uses, as the last inspection found them, which can be deleted all at once; the files of a
 * deleted agent are deleted one by one, after showing what is in them.
 *
 * @extends ListPageLayout<UnusedVolume>
 */
#[TypeScript]
#[Dialog(AgentFilesDialog::class)]
#[Route('/projects/unused-files', 'projects.unused-files')]
#[PageRequest(ProjectUnusedFilesRequest::class)]
final class UnusedFilesPage extends ListPageLayout
{
    #[Hidden, FromContainer(KeptCopyReader::class)]
    public KeptCopyReader $keptCopies;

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
        return new ListQuery(UnusedVolume::query()->notDeleted()->oneOfEachInstall()->inListOrder());
    }

    /**
     * Every volume, as the row of an earlier install stands for all it left.
     *
     * @return Option<ListSource<UnusedVolume>>
     */
    #[Override]
    protected function countedRecords(): Option
    {
        return new Some(new ListQuery(UnusedVolume::query()->notDeleted()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemComponent(): Option
    {
        return self::relativeComponent('components/unused/UnusedFilesItem');
    }

    /**
     * The rows with the projects their labels name and the folders of each earlier install, read at once for the whole
     * page.
     *
     * @param  list<UnusedVolume>  $records
     * @return list<ListPageItemData>
     */
    #[Override]
    protected function itemsOf(array $records): array
    {
        $volumes = new Collection($records)->load('project.storages');
        $installs = $volumes->where('fault', VolumeFault::OtherJournal);
        $installKeys = $installs->map(self::installKeyOf(...))->values()->all();

        $left = UnusedVolume::query()
            ->forInstalls($installKeys)
            ->newestMadeFirst()
            ->inParts()
            ->collect()
            ->groupBy(self::installKeyOf(...))
            ->all();

        return $volumes->map(self::rowOf(?, $left))->values()->all();
    }

    /**
     * The row of the volume, or of the earlier install it stands for.
     *
     * @param  UnusedVolume  $volume
     * @param  array<string, Support\Collection<int, UnusedVolume>>  $left  what each earlier install left
     * @return ListPageItemData
     */
    private static function rowOf(UnusedVolume $volume, array $left): ListPageItemData
    {
        if ($volume->fault->is(VolumeFault::OtherJournal)) {
            return EarlierInstallListItemData::ofVolumes($left[self::installKeyOf($volume)]);
        }

        return $volume->toListItem();
    }

    /**
     * The key of the install that made the volume.
     */
    private static function installKeyOf(UnusedVolume $volume): string
    {
        return $volume->installKey();
    }

    /**
     * The deleted projects still being cleaned up, by the name and number each had, and the agents that are gone and
     * whose copy stays on a machine.
     */
    #[Override]
    protected function note(): Option
    {
        $leftovers = ProjectLeftover::query()->uncleaned()->get()->map(self::nameOf(...))->all();
        $agents = $this->keptCopies->agentNames();
        $lines = [];

        if ($leftovers !== []) {
            $lines[] = __('projects.pages.unused_files.leftovers', ['projects' => implode(', ', $leftovers)]);
        }

        if ($agents !== []) {
            $lines[] = __('projects.pages.unused_files.kept_copies', ['agents' => implode(', ', $agents)]);
        }

        return Option::when($lines !== [], implode(' · ', $lines));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function frameReloadSignals(): array
    {
        return [ProjectLeftoverEvent::class];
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
        return PageNoticeData::of(
            Icon::File,
            __('projects.pages.unused_files.empty_notice.title'),
            __('projects.pages.unused_files.empty_notice.text'),
        );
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
        if (! UnusedVolume::query()->deletableTogether()->exists()) {
            return None::create();
        }

        $address = ReaderActionAddress::withoutRecord(DeleteUnusedVolumesCommand::class, [
            'notice' => __('projects.pages.unused_files.deleted'),
        ]);

        $deleteAll = PageActionData::post(__('projects.pages.unused_files.delete_all'), $address)
            ->withConfirm(__('projects.pages.unused_files.delete_all_question'))
            ->withConfirmLine(__('projects.pages.unused_files.delete_all_line'))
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('projects.title'), route('projects.index'))];
    }
}
