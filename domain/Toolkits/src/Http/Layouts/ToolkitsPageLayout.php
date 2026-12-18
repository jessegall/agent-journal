<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Data\PageLinkData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Toolkits\Data\ToolEditorData;
use Domain\Toolkits\Data\ToolkitArchiveFormData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Data\ToolkitEditorReviewData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Events\ToolkitArchiveEvent;
use Domain\Toolkits\Http\Resolvers\ToolEditorResolver;
use Domain\Toolkits\Http\Resolvers\ToolkitArchiveFormResolver;
use Domain\Toolkits\Http\Resolvers\ToolkitEditorResolver;
use Domain\Toolkits\Http\Resolvers\ToolkitEditorReviewResolver;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Models\ToolkitSelection;
use Illuminate\Database\Eloquent\Model;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;

/**
 * The Toolkits section: its three tabs, Images, Toolkits and Tools, the ways to make each, and the dialogs that make a
 * toolkit or a tool from any of them.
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
     * What the form of a new tool starts with, read when it opens.
     */
    #[DataResolver(ToolEditorResolver::class)]
    public OptionalProp|ToolEditorData $toolEditor;

    /**
     * The archive the viewer is making tools of, read again while its check runs.
     */
    #[DataResolver(ToolkitArchiveFormResolver::class, invalidatedBy: [ToolkitArchiveEvent::class])]
    public LiveProp|ToolkitArchiveFormData $archive;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('toolkits.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function dialogs(): array
    {
        return [
            ...ToolkitEditorData::dialogs(),
            ToolEditorData::dialog(),
            ToolkitArchiveFormData::dialog(),
        ];
    }

    /**
     * The section's three tabs, Images first, each with its icon and how many it holds.
     *
     * @return list<PageLinkData>
     */
    #[Override]
    final protected function views(): array
    {
        $toolkitCount = ToolkitEntry::query()->available()->forType(EntryType::Toolkit)->count();
        $toolCount = ToolkitEntry::query()->available()->forType(EntryType::Tool)->count();
        $imageCount = ToolkitSelection::query()->active()->count();

        return [
            $this->tabOf(__('toolkits.views.images'), 'toolkits.index', Icon::Layers, $imageCount),
            $this->tabOf(__('toolkits.views.toolkits'), 'toolkits.catalogue', EntryType::Toolkit->icon(), $toolkitCount),
            $this->tabOf(__('toolkits.views.tools'), 'toolkits.tools', EntryType::Tool->icon(), $toolCount),
        ];
    }

    /**
     * The quick actions beside the list on every tab: a new image, a new toolkit and a new tool.
     *
     * @return list<WayData>
     */
    #[Override]
    final protected function ways(): array
    {
        return [
            WayData::of(Icon::Layers, self::newImageAction(), __('toolkits.images.way_line')),
            WayData::of(EntryType::Toolkit->icon(), self::newToolkitAction(), __('toolkits.landing.way_line')),
            WayData::of(EntryType::Tool->icon(), self::newToolAction(), __('toolkits.tools.way_line')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function landingLine(): Option
    {
        return new Some($this->tabLine());
    }

    /**
     * The action that opens the page of a new image.
     */
    final protected static function newImageAction(): PageActionData
    {
        return PageActionData::visit(__('toolkits.images.new_image'), route('toolkits.images.create'))
            ->withIcon(Icon::Add);
    }

    /**
     * The action that opens the dialog of a new toolkit.
     */
    final protected static function newToolkitAction(): PageActionData
    {
        return ToolkitEditorData::action(ToolkitEditorData::CREATE)->withIcon(Icon::Add);
    }

    /**
     * The action that opens the form of a new tool.
     */
    final protected static function newToolAction(): PageActionData
    {
        return ToolEditorData::action()->withIcon(Icon::Add);
    }

    /**
     * One tab of the section, chosen when the page belongs to its route.
     */
    private function tabOf(string $label, string $route, Icon $icon, int $count): PageLinkData
    {
        $isCurrent = $this->viewRoute() === $route;
        $address = route($route);

        return PageLinkData::of($label, $address, $isCurrent)->withIcon($icon)->withCount($count);
    }

    /**
     * The route of the tab the page belongs to.
     */
    abstract protected function viewRoute(): string;

    /**
     * The line under the title beside the list, on what the tab holds.
     */
    abstract protected function tabLine(): string;
}
