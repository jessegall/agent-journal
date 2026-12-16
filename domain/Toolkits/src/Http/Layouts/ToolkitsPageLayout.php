<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Toolkits\Data\ToolkitArchiveFormData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Data\ToolkitEditorReviewData;
use Domain\Toolkits\Events\ToolkitArchiveEvent;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Http\Resolvers\ToolkitArchiveFormResolver;
use Domain\Toolkits\Http\Resolvers\ToolkitEditorResolver;
use Domain\Toolkits\Http\Resolvers\ToolkitEditorReviewResolver;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Support\EntryUsageReader;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The list of toolkits and tools, one type at a time, beside the images they go in.
 *
 * @extends ListPageLayout<ToolkitEntry>
 */
abstract class ToolkitsPageLayout extends ListPageLayout
{
    /**
     * What the dialog of a toolkit starts with, read when it opens.
     */
    #[DataResolver(ToolkitEditorResolver::class)]
    public OptionalProp|ToolkitEditorData $editor;

    /**
     * The toolkit as it is filled in now, read on every change of it.
     */
    #[DataResolver(ToolkitEditorReviewResolver::class)]
    public OptionalProp|ToolkitEditorReviewData $editorReview;

    /**
     * The archive the viewer is making tools of, read again while its check runs.
     */
    #[DataResolver(ToolkitArchiveFormResolver::class, invalidatedBy: [ToolkitArchiveEvent::class])]
    public LiveProp|ToolkitArchiveFormData $archive;

    #[Override]
    final public function title(): string
    {
        return __('toolkits.title');
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(ToolkitEntry::query()->available()->orderedByName());
    }

    #[Override]
    final protected function itemsOf(array $records): array
    {
        return new EntryUsageReader()->itemsOf($records);
    }

    #[Override]
    final protected function topComponent(): Option
    {
        return self::relativeComponent('components/image/UnsavedImages');
    }

    #[Override]
    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/ToolkitListItem');
    }

    #[Override]
    final protected function filterType(): Option
    {
        return new Some(ToolkitListFilter::class);
    }

    #[Override]
    final protected function countsFilters(): bool
    {
        return true;
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Toolbox,
            'title' => __('toolkits.empty_notice.title'),
            'text' => __('toolkits.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        return PageActionSetData::withOptions(ToolkitEditorData::action(ToolkitEditorData::CREATE), [
            ToolkitArchiveFormData::action(),
        ]);
    }

    #[Override]
    final protected function wayLine(): string
    {
        return __('toolkits.landing.way_line');
    }

    #[Override]
    final protected function dialogs(): array
    {
        return [
            ...ToolkitEditorData::dialogs(),
            ToolkitArchiveFormData::dialog(),
        ];
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('toolkits.index');
    }
}
