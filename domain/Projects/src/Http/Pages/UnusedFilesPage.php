<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Screens\Attributes\Route;
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Http\Filters\UnusedFilesFilter;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Models\UnusedVolume;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The volumes the last inspection could not recognise for sure. Nothing here deletes one.
 *
 * @extends ListPageLayout<UnusedVolume>
 */
#[TypeScript]
#[Route('/projects/unused-files', 'projects.unused-files')]
final class UnusedFilesPage extends ListPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return __('projects.pages.unused_files.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(): ListQuery
    {
        return new ListQuery(UnusedVolume::query()->byName());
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
     * {@inheritDoc}
     */
    #[Override]
    protected function actions(): PageActionSetData
    {
        $address = ReaderActionAddress::withoutRecord(StartInstallationInspectionCommand::class, [
            'notice' => __('projects.pages.unused_files.checking'),
        ]);

        return PageActionSetData::withPrimary(PageActionData::post(__('projects.pages.unused_files.check'), $address));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function listHref(): string
    {
        return route('projects.unused-files');
    }
}
