<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\WayData;
use App\Http\Layouts\ListPageLayout;
use Domain\Toolkits\Commands\CreateToolkitImage\CreateToolkitImageCommand;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Http\Dialogs\ArchiveDialog;
use Domain\Toolkits\Http\Dialogs\CreateToolkitDialog;
use Domain\Toolkits\Http\Dialogs\ToolDialog;
use Domain\Toolkits\Support\EntryUsageReader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The Toolkits section: its three tabs, Images, Toolkits and Tools, the ways to make an image, a toolkit or a tool, and the
 * dialogs that make one from any of them.
 *
 * @template TModel of Model
 *
 * @extends ListPageLayout<TModel>
 */
#[Dialog(CreateToolkitDialog::class, ToolDialog::class, ArchiveDialog::class)]
abstract class ToolkitsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(EntryUsageReader::class)]
    public EntryUsageReader $usage;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('toolkits.title');
    }

    /**
     * From each tab to the two others.
     *
     * @return list<PageActionData>
     */
    #[Override]
    final protected function views(): array
    {
        $views = [
            'toolkits.images.index' => self::imagesAction(),
            'toolkits.index' => self::viewAction(__('toolkits.views.toolkits'), 'toolkits.index', EntryType::Toolkit),
            'toolkits.tools' => self::viewAction(__('toolkits.views.tools'), 'toolkits.tools', EntryType::Tool),
        ];

        return array_values(Arr::except($views, $this->viewRoute()));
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
            WayData::of(Icon::Layers, self::newImageAction(), __('toolkits.images_page.way_line')),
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
     * The action that makes an image under a name to change, and opens it.
     */
    final protected static function newImageAction(): PageActionData
    {
        $values = ['name' => __('toolkits.images_page.new_name')];
        $href = ReaderActionAddress::withoutRecord(CreateToolkitImageCommand::class, $values);

        return PageActionData::post(__('toolkits.images_page.new'), $href)->withIcon(Icon::Add);
    }

    /**
     * The action that opens the dialog of a new toolkit.
     */
    final protected static function newToolkitAction(): PageActionData
    {
        return PageActionData::dialog(
            __('toolkits.actions.create'),
            DialogReferenceData::to(CreateToolkitDialog::class),
        )->withIcon(Icon::Add);
    }

    /**
     * The action that opens the form of a new tool.
     */
    final protected static function newToolAction(): PageActionData
    {
        return PageActionData::dialog(
            __('toolkits.actions.new_tool'),
            DialogReferenceData::to(ToolDialog::class),
        )->withIcon(Icon::Add);
    }

    /**
     * The action that opens the dialog that makes tools of a release archive.
     */
    final protected static function archiveAction(): PageActionData
    {
        return PageActionData::dialog(__('toolkits.actions.archive'), DialogReferenceData::to(ArchiveDialog::class));
    }

    /**
     * Opens the images.
     */
    private static function imagesAction(): PageActionData
    {
        $images = PageActionData::visit(__('toolkits.views.images'), route('toolkits.images.index'));

        return $images->withIcon(Icon::Layers);
    }

    /**
     * Opens one view of the section.
     */
    private static function viewAction(string $label, string $route, EntryType $type): PageActionData
    {
        return PageActionData::visit($label, route($route))->withIcon($type->icon());
    }

    /**
     * The route of the view the page belongs to.
     */
    abstract protected function viewRoute(): string;

    /**
     * The line under the title beside the list, on what the tab holds.
     */
    abstract protected function tabLine(): string;

    /**
     * Its landing page holds the line of the tab alone, so nothing that happens changes it.
     */
    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
    }
}
