<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts\Documents;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\ChildPages\Contracts\TabPageProvider;
use App\Http\Pages\ChildPages\ProvidesChildPages;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Documents\Http\Pages\Documents\Data\DocumentPageTargetData;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentPageTargetResolver;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Models\LibraryEntry;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Every page of one document beside the library: its header and its tabs, each tab a page of its own at its own address.
 */
abstract class DocumentShowPageLayout extends DocumentsPageLayout implements ChildPage, TabPageProvider
{
    use ProvidesChildPages;

    #[Resolver(DocumentPageTargetResolver::class)]
    public ClosureLazy|DocumentPageTargetData $target;

    #[Hidden, FromContainer(DocumentPageRequest::class)]
    public DocumentPageRequest $request;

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
    public ClosureLazy|PageComponentData $tabComponent {
        get => Lazy::closure(fn () => $this->relativeComponent(static::tabComponentPath()));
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
        return $this->relativeComponent('pages/documents/partials/DocumentShow');
    }

    protected function selectedKey(): string
    {
        return LibraryEntry::DOCUMENT.'-'.$this->request->targetNumber();
    }
}
