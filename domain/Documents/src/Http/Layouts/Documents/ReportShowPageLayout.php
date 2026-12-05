<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts\Documents;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\ChildPages\Contracts\TabPageProvider;
use App\Http\Pages\ChildPages\ProvidesChildPages;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Documents\Http\Pages\Documents\Data\ReportPageTargetData;
use Domain\Documents\Http\Pages\Documents\Resolvers\ReportPageTargetResolver;
use Domain\Documents\Models\LibraryEntry;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Optional;

/**
 * Every page of one report beside the library: its header and its tabs, each tab a page of its own at its own address.
 */
abstract class ReportShowPageLayout extends DocumentsPageLayout implements ChildPage, TabPageProvider
{
    use ProvidesChildPages;

    #[Resolver(ReportPageTargetResolver::class)]
    public ReportPageTargetData $target;

    /**
     * The key of the tab this page is.
     */
    #[Computed]
    public string $tab {
        get => $this->tab ??= static::key();
    }

    /**
     * The component drawn below the tabs.
     */
    #[Computed]
    public PageComponentData $tabComponent {
        get => $this->tabComponent ??= $this->relativeComponent(static::tabComponentPath());
    }

    /**
     * The path of the component this tab draws below the tabs, from the Documents domain's resources/js folder.
     */
    abstract protected static function tabComponentPath(): string;

    public static function countFor(string $targetId): Optional
    {
        return Optional::create();
    }

    protected function slotComponent(): PageComponentData
    {
        return $this->relativeComponent('pages/documents/partials/ReportShow');
    }

    protected function selectedKey(): string
    {
        return LibraryEntry::REPORT.'-'.$this->target->report->number;
    }
}
