<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Data\PageComponentData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\Reading\ReadingArticleData;
use App\Http\Data\Reading\ReadingContentsData;
use App\Http\Data\Reading\ReadingHitGroupData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
use Closure;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A page that is read, on the whole screen without the journal's sidebar: the contents of what it belongs to beside it,
 * its text in the middle, its headings on the right, and one way back to where the reader was. It draws what the page
 * gives it, wherever that comes from.
 */
abstract class ReadingPageLayout extends PageObject implements Screen
{
    /**
     * The name of the page, for the browser's tab.
     */
    #[Computed]
    public ClosureLazy|string $title {
        get => Lazy::closure(fn (): string => $this->title());
    }

    /**
     * The shell leaves the whole screen to the page.
     */
    #[Computed]
    public ClosureLazy|bool $isFullScreen {
        get => Lazy::closure(static fn (): bool => true);
    }

    /**
     * The name of the whole the page belongs to, above its contents.
     */
    #[Computed]
    public ClosureLazy|string $name {
        get => Lazy::closure(fn (): string => $this->name());
    }

    /**
     * Where the one way back leads; without it, back to the page the reader came from.
     *
     * @var ClosureLazy|Option<ReadingLinkData>
     */
    #[Computed]
    public ClosureLazy|Option $back {
        get => DataResolver::lazyReadOf($this->wayBack(...));
    }

    /**
     * The contents beside the page; none for a page that stands alone.
     *
     * @var LiveProp|ClosureLazy|Option<ReadingContentsData>
     */
    #[Computed]
    public LiveProp|ClosureLazy|Option $contents {
        get => $this->followed($this->contents(...), $this->contentsSignals());
    }

    /**
     * The words in the search field; none for a whole that cannot be searched.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    public ClosureLazy|Option $searchLabel {
        get => DataResolver::lazyReadOf($this->searchLabel(...));
    }

    /**
     * The page to read; none for a page that draws something else there.
     *
     * @var LiveProp|ClosureLazy|Option<ReadingArticleData>
     */
    #[Computed]
    public LiveProp|ClosureLazy|Option $article {
        get => $this->followed($this->article(...), $this->articleSignals());
    }

    /**
     * What stands in the bar above the page, such as its history; none for a page without one.
     *
     * @var ClosureLazy|Option<PageComponentData>
     */
    #[Computed]
    public ClosureLazy|Option $bar {
        get => DataResolver::lazyReadOf($this->bar(...));
    }

    /**
     * What changes the contents in their place; none for contents a reader cannot change.
     *
     * @var ClosureLazy|Option<PageComponentData>
     */
    #[Computed]
    public ClosureLazy|Option $contentsEditor {
        get => DataResolver::lazyReadOf($this->contentsEditor(...));
    }

    /**
     * What the page draws in place of its text, such as a list, or around it when it has both; none for a page that is
     * only read.
     *
     * @var ClosureLazy|Option<PageComponentData>
     */
    #[Computed]
    public ClosureLazy|Option $mainComponent {
        get => DataResolver::lazyReadOf($this->mainComponent(...));
    }

    /**
     * What the words searched for were found in, in each part of the whole; read as the reader types.
     *
     * @var list<ReadingHitGroupData>
     */
    #[Computed]
    #[DataCollectionOf(ReadingHitGroupData::class)]
    public OptionalProp|array $hitGroups {
        get => new OptionalProp($this->hitGroups(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function component(): string
    {
        return 'reading/Index';
    }

    /**
     * The page has a way back of its own.
     */
    #[Override]
    final protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * The name of the whole the page belongs to, such as Help or the name of a book.
     */
    abstract protected function name(): string;

    /**
     * What the words searched for were found in, a group for each part of the whole.
     *
     * @return list<ReadingHitGroupData>
     */
    abstract protected function hitGroups(): array;

    /**
     * Where the way back leads; none for the page the reader came from.
     *
     * @return Option<ReadingLinkData>
     */
    protected function wayBack(): Option
    {
        return new None();
    }

    /**
     * The contents beside the page; none by default.
     *
     * @return Option<ReadingContentsData>
     */
    protected function contents(): Option
    {
        return new None();
    }

    /**
     * The words in the search field; none by default, which leaves the search out.
     *
     * @return Option<string>
     */
    protected function searchLabel(): Option
    {
        return new None();
    }

    /**
     * The page to read; none by default.
     *
     * @return Option<ReadingArticleData>
     */
    protected function article(): Option
    {
        return new None();
    }

    /**
     * What stands in the bar above the page; none by default.
     *
     * @return Option<PageComponentData>
     */
    protected function bar(): Option
    {
        return new None();
    }

    /**
     * What changes the contents in their place; none by default.
     *
     * @return Option<PageComponentData>
     */
    protected function contentsEditor(): Option
    {
        return new None();
    }

    /**
     * The event groups that change what is read and its contents; none by default.
     *
     * @return list<class-string>
     */
    protected function readingSignals(): array
    {
        return [];
    }

    /**
     * The event groups that change the contents: those of the page, unless it names fewer.
     *
     * @return list<class-string>
     */
    protected function contentsSignals(): array
    {
        return $this->readingSignals();
    }

    /**
     * The event groups that change the article: those of the page, unless it names fewer.
     *
     * @return list<class-string>
     */
    protected function articleSignals(): array
    {
        return $this->readingSignals();
    }

    /**
     * The record those events have to happen in, such as the book the page is of; none for a page that listens to each.
     *
     * @return Option<RecordReference>
     */
    protected function readingPlace(): Option
    {
        return new None();
    }

    /**
     * The value, read again after each event that changes it; one nothing changes comes with the page alone.
     *
     * @template TValue
     *
     * @param  Closure(): TValue  $read
     * @param  list<class-string>  $signals
     * @return LiveProp|ClosureLazy
     */
    private function followed(Closure $read, array $signals): LiveProp|ClosureLazy
    {
        if ($signals === []) {
            return DataResolver::lazyReadOf($read);
        }

        return $this->readingPlace()
            ->map(DataResolver::liveReadInRecord($read, $signals, ?))
            ->getOrCall(static fn (): LiveProp => DataResolver::liveReadOf($read, $signals));
    }

    /**
     * What the page draws in place of its text or around it; none by default.
     *
     * @return Option<PageComponentData>
     */
    protected function mainComponent(): Option
    {
        return new None();
    }
}
