<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorAddressData;
use App\Http\Data\EditorFieldsData;
use App\Http\Data\EditorTextData;
use App\Http\Data\ReaderTitleExtensionData;
use App\Http\Data\ShippedStateData;
use App\Http\Data\TextWordsOfferData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\QuotePanel;
use App\Http\Screens\Contracts\ChildScreenRegistry;
use App\Http\Screens\Contracts\Screen;
use App\Http\Screens\Data\ChildScreenTabData;
use App\Http\Screens\Data\PagePanelData;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The full page of one text, which is read and written in the same place, with what belongs to it in a panel beside it
 * when one is open.
 */
abstract class EditorPageLayout extends PageObject implements Screen
{
    #[Hidden, FromContainer(ChildScreenRegistry::class)]
    public ChildScreenRegistry $childScreens;

    /**
     * The text, read again after each event that changes it; a text nothing changes comes with the page alone.
     */
    #[Computed]
    public LiveProp|ClosureLazy|EditorTextData $text {
        get {
            if ($this->reloadSignals() === []) {
                return Lazy::closure($this->readText(...));
            }

            return DataResolver::liveReadWithLateEvents($this->readText(...), $this->textAndActionEvents(...));
        }
    }

    /**
     * What stands around the text and stays the same while it is written.
     */
    #[Computed]
    public ClosureLazy|EditorFieldsData $textFields {
        get => Lazy::closure(fn (): EditorFieldsData => $this->readText()->fields);
    }

    /**
     * Which text is shown and where it is saved.
     */
    #[Computed]
    public ClosureLazy|EditorAddressData $textAddress {
        get => Lazy::closure(fn (): EditorAddressData => $this->readText()->address());
    }

    /**
     * The mark of a changed shipped text, with its view of the original; none for any other.
     *
     * @var LiveProp|ClosureLazy|Option<ShippedStateData>
     */
    #[Computed]
    public LiveProp|ClosureLazy|Option $shipped {
        get {
            if (! $this->canBeShipped() || $this->reloadSignals() === []) {
                return DataResolver::lazyReadOf($this->shippedState(...));
            }

            return DataResolver::liveReadWithLateEvents($this->shippedState(...), $this->textEvents(...));
        }
    }

    /**
     * What the domains add to the line under the title, read again after each event that changes it.
     *
     * @var LiveProp|list<ReaderTitleExtensionData>
     */
    #[Computed]
    #[DataCollectionOf(ReaderTitleExtensionData::class)]
    public LiveProp|array $titleExtensions {
        get => DataResolver::liveReadWithLateEvents($this->readTitleExtensions(...), $this->titleExtensionEvents(...));
    }

    /**
     * The name of the text, for the browser's tab.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    /**
     * The panels that can be opened beside the text, each a button in the page's header.
     *
     * @var list<ChildScreenTabData>
     */
    #[Computed]
    #[DataCollectionOf(ChildScreenTabData::class)]
    public ClosureLazy|array $panels {
        get => Lazy::closure(fn (): array => array_map($this->tabOf(...), $this->panelPages()));
    }

    /**
     * The panel that opens with the words chosen in the text.
     *
     * @var ClosureLazy|Option<ChildScreenTabData>
     */
    #[Computed]
    public ClosureLazy|Option $quotePanel {
        get => DataResolver::lazyReadOf($this->findQuotePanel(...));
    }

    /**
     * The buttons the domains add beside words chosen in the text.
     *
     * @var ClosureLazy|list<TextWordsOfferData>
     */
    #[Computed]
    #[DataCollectionOf(TextWordsOfferData::class)]
    public ClosureLazy|array $wordsOffers {
        get => DataResolver::lazyReadOf($this->offersOnWords(...));
    }

    /**
     * The panel that is open, headed by its own name.
     */
    #[Computed]
    public ClosureLazy|PagePanelData $panel {
        get => Lazy::closure(fn (): PagePanelData => $this->panelOf());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function component(): string
    {
        return 'editor/Editor';
    }

    /**
     * The page has a header of its own, which holds the path.
     */
    #[Override]
    final protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * The text, which its values read once.
     */
    private function readText(): EditorTextData
    {
        return once($this->textOf(...));
    }

    /**
     * The text the page shows.
     */
    abstract protected function textOf(): EditorTextData;

    /**
     * The layout whose child pages are the panels of this text.
     *
     * @return class-string
     */
    abstract protected function panelLayout(): string;

    /**
     * The address of the text without a panel.
     */
    abstract protected function textHref(): string;

    /**
     * The route values of the text's pages.
     *
     * @return array<string, string>
     */
    abstract protected function routeValues(): array;

    /**
     * The event groups that change the text; none for a text nothing changes.
     *
     * @return list<class-string>
     */
    abstract protected function reloadSignals(): array;

    /**
     * The event groups that change only the actions beside the text, wherever they happen.
     *
     * @return list<class-string>
     */
    protected function actionReloadSignals(): array
    {
        return [];
    }

    /**
     * The names of the events after which the text or an action beside it says something else.
     *
     * @return list<string>
     */
    private function textAndActionEvents(): array
    {
        $actions = array_map(DataResolver::broadcastNameOf(...), $this->actionReloadSignals());

        return [...$this->textEvents(), ...$actions];
    }

    /**
     * The records whose text the page shows, which is read again only for events in these; none for a text without one.
     *
     * @return list<RecordReference>
     */
    protected function textRecords(): array
    {
        return [];
    }

    /**
     * The names of the events that change the text, worked out when it is sent, as they need the text itself.
     *
     * @return list<string>
     */
    final protected function textEvents(): array
    {
        return DataResolver::broadcastNamesAt($this->reloadSignals(), $this->textRecords());
    }

    /**
     * Whether the text can be one the journal ships; not unless the page says so.
     */
    protected function canBeShipped(): bool
    {
        return false;
    }

    /**
     * How a shipped text differs from what the journal ships; none unless the page has one.
     *
     * @return Option<ShippedStateData>
     */
    protected function shippedState(): Option
    {
        return new None();
    }

    /**
     * The child page whose panel is open; none for the text alone.
     *
     * @return Option<class-string>
     */
    protected function openPanelPage(): Option
    {
        return new None();
    }

    /**
     * What the domains add to the line under the title; nothing for a text that is no record.
     *
     * @return list<ReaderTitleExtensionData>
     */
    protected function readTitleExtensions(): array
    {
        return [];
    }

    /**
     * The broadcasts that change what the domains add under the title.
     *
     * @return list<string>
     */
    protected function titleExtensionEvents(): array
    {
        return [];
    }

    /**
     * What the domains offer for words chosen in the text; nothing for a text that is no record.
     *
     * @return list<TextWordsOfferData>
     */
    protected function offersOnWords(): array
    {
        return [];
    }

    /**
     * Whether others may open the text, so that it can be talked about.
     */
    protected function isShared(): bool
    {
        return true;
    }

    /**
     * The panels of the text; those that talk about it only once others may open it.
     *
     * @return list<class-string>
     */
    private function panelPages(): array
    {
        $pages = $this->childScreens->childrenOf($this->panelLayout());

        return array_values(array_filter($pages, $this->isOffered(...)));
    }

    /**
     * Whether the panel is there for this text; one to talk about it waits until others may open the text.
     *
     * @param  class-string  $page
     * @return bool
     */
    private function isOffered(string $page): bool
    {
        return $this->isShared() || ! self::takesQuote($page);
    }

    /**
     * The panel that opens with the chosen words; none for a text nobody talks about.
     *
     * @return Option<ChildScreenTabData>
     */
    private function findQuotePanel(): Option
    {
        $page = array_find($this->panelPages(), self::takesQuote(...));

        return Option::fromValue($page)->map($this->tabOf(...));
    }

    /**
     * Whether the panel opens with the words chosen in the text.
     *
     * @param  class-string  $page
     * @return bool
     */
    private static function takesQuote(string $page): bool
    {
        return Reflector::of($page)->findAttribute(QuotePanel::class)->isDefined();
    }

    /**
     * The panel as a button of the page's header.
     *
     * @param  class-string  $page
     * @return ChildScreenTabData
     */
    private function tabOf(string $page): ChildScreenTabData
    {
        return ChildScreenTabData::ofPage($page, $this->routeValues());
    }

    /**
     * The open panel, with the address that closes it.
     */
    private function panelOf(): PagePanelData
    {
        $open = $this->openPanelPage();
        $openKey = $open->map(static fn (string $page): string => ChildScreen::of($page)->key);
        $heading = $open->map(static fn (string $page): string => ChildScreen::of($page)->label());

        return PagePanelData::from([
            'key' => 'editor',
            'label' => __('core.editor.panel_label'),
            'openKey' => $openKey->getOrCall(Optional::create(...)),
            'component' => $open->map(PanelComponent::of(...))->getOrCall(Optional::create(...)),
            'closeHref' => $this->textHref(),
            'heading' => $heading->getOrCall(Optional::create(...)),
        ]);
    }
}
