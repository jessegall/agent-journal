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
use Domain\Projects\Commands\StartInstallationInspection\StartInstallationInspectionCommand;
use Domain\Projects\Models\UnknownVolume;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The volumes the last inspection could not recognise for sure. Nothing here deletes one.
 *
 * @extends ListPageLayout<UnknownVolume>
 */
#[TypeScript]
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
        return new ListQuery(UnknownVolume::query()->byName());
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
        $address = ReaderActionAddress::withoutRecord(StartInstallationInspectionCommand::class);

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
