<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts\Documents;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Http\Pages\ChildPages\Contracts\TabPageProvider;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Documents\Data\DocumentFeedbackSectionData;
use Domain\Documents\Data\DraftState;
use Domain\Documents\Http\Pages\Documents\Data\RecordHeaderData;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentFeedbackChoicesDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\DocumentHeaderDataResolver;
use Domain\Documents\Http\Pages\Documents\Resolvers\RecordEditingDataResolver;
use Domain\Documents\Http\Requests\DocumentPageRequest;
use Domain\Documents\Models\LibraryEntry;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * Every page of one document beside the library: its header and its tabs, each tab a page of its own at its own address.
 *
 * @deprecated
 */
abstract class DocumentShowPageLayout extends DocumentsPageLayout implements ChildPage, TabPageProvider
{
    #[DataResolver(DocumentHeaderDataResolver::class)]
    public ClosureLazy|RecordHeaderData $record;

    #[DataResolver(RecordEditingDataResolver::class)]
    public ClosureLazy|DraftState $editing;

    /**
     * Who feedback may be asked of, read only by the reload a feedback menu opening makes.
     */
    #[DataResolver(DocumentFeedbackChoicesDataResolver::class)]
    public OptionalProp|DocumentFeedbackSectionData $feedbackChoices;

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
