<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\Reading\ReadingArticleData;
use App\Http\Data\Reading\ReadingContentsData;
use App\Http\Data\Reading\ReadingHitGroupData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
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
     * @var ClosureLazy|Option<ReadingContentsData>
     */
    #[Computed]
    public ClosureLazy|Option $contents {
        get => DataResolver::lazyReadOf($this->contents(...));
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
     * @var ClosureLazy|Option<ReadingArticleData>
     */
    #[Computed]
    public ClosureLazy|Option $article {
        get => DataResolver::lazyReadOf($this->article(...));
    }

    /**
     * What the page draws in place of a text, such as a list; none for a page that is read.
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
     * What the page draws in place of a text; none by default.
     *
     * @return Option<PageComponentData>
     */
    protected function mainComponent(): Option
    {
        return new None();
    }
}
