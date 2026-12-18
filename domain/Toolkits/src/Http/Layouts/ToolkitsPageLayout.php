<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageLinkData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Toolkits\Contracts\ToolkitsTab;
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
use Domain\Toolkits\Support\EntryUsageReader;
use Domain\Toolkits\Support\ToolkitsTabReader;
use Illuminate\Database\Eloquent\Model;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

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
    #[DataResolver(ToolkitArchiveFormResolver::class, reloadSignals: [ToolkitArchiveEvent::class])]
    public LiveProp|ToolkitArchiveFormData $archive;

    #[Hidden, FromContainer(ToolkitsTabReader::class)]
    public ToolkitsTabReader $addedTabs;

    #[Hidden, FromContainer(EntryUsageReader::class)]
    public EntryUsageReader $usage;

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
     * The question that keeps an image's unsaved changes from being left by accident, on every tab of the toolkits.
     *
     * @return Option<PageComponentData>
     */
    #[Override]
    final protected function topComponent(): Option
    {
        $component = PageComponentData::ofPage(self::class, 'exports/UnsavedImages');

        return Some::create($component);
    }

    /**
     * The section's tabs, those other domains add first, each with its icon and how many it holds.
     *
     * @return list<PageLinkData>
     */
    #[Override]
    final protected function views(): array
    {
        $toolkitCount = ToolkitEntry::query()->available()->forType(EntryType::Toolkit)->count();
        $toolCount = ToolkitEntry::query()->available()->forType(EntryType::Tool)->count();

        return [
            ...array_map($this->addedTabOf(...), $this->addedTabs->tabs()),
            $this->tabOf(__('toolkits.views.toolkits'), 'toolkits.index', EntryType::Toolkit->icon(), $toolkitCount),
            $this->tabOf(__('toolkits.views.tools'), 'toolkits.tools', EntryType::Tool->icon(), $toolCount),
        ];
    }

    /**
     * The quick actions beside the list on every tab: those of the added tabs, a new toolkit and a new tool.
     *
     * @return list<WayData>
     */
    #[Override]
    final protected function ways(): array
    {
        return [
            ...array_map(self::addedWayOf(...), $this->addedTabs->tabs()),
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
     * The added tab, current while one of its pages is shown.
     */
    private function addedTabOf(ToolkitsTab $tab): PageLinkData
    {
        return $tab->tab($this->viewRoute());
    }

    /**
     * The quick action of the added tab.
     */
    private static function addedWayOf(ToolkitsTab $tab): WayData
    {
        return $tab->way();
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
