<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageLinkData;
use App\Http\Layouts\ListPageLayout;
use Domain\Toolkits\Data\ToolkitArchiveFormData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Data\ToolkitEditorReviewData;
use Domain\Toolkits\Events\ToolkitArchiveEvent;
use Domain\Toolkits\Http\Resolvers\ToolkitArchiveFormResolver;
use Domain\Toolkits\Http\Resolvers\ToolkitEditorResolver;
use Domain\Toolkits\Http\Resolvers\ToolkitEditorReviewResolver;
use Illuminate\Database\Eloquent\Model;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;

/**
 * The Toolkits section: its two views, Images and Toolkits, and the dialogs that make a toolkit from either.
 *
 * @template TModel of Model
 *
 * @extends ListPageLayout<TModel>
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

    /**
     * The section's two views, Images first.
     *
     * @return list<PageLinkData>
     */
    #[Override]
    final protected function views(): array
    {
        $view = $this->viewRoute();

        return [
            PageLinkData::of(__('toolkits.views.images'), route('toolkits.index'), $view === 'toolkits.index'),
            PageLinkData::of(__('toolkits.views.toolkits'), route('toolkits.catalogue'), $view === 'toolkits.catalogue'),
        ];
    }

    /**
     * The route of the view the page belongs to.
     */
    abstract protected function viewRoute(): string;
}
