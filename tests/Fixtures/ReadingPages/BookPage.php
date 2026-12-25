<?php

declare(strict_types=1);

namespace Tests\Fixtures\ReadingPages;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Reading\ReadingArticleData;
use App\Http\Data\Reading\ReadingChapterData;
use App\Http\Data\Reading\ReadingContentsData;
use App\Http\Data\Reading\ReadingHitData;
use App\Http\Data\Reading\ReadingHitGroupData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Layouts\ReadingPageLayout;
use App\Http\Support\ReadingText;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * A page of a book of 60 pages in 10 chapters, one with a very long name: what the reading screen gets from records.
 */
final class BookPage extends ReadingPageLayout
{
    public const string ADDRESS = '/test-book';

    public const string SUMMARY = 'Seven states, and one way between them.';

    public const string SEARCH = 'Search this book';

    private const int CHAPTERS = 10;

    private const int PAGES = 6;

    #[Hidden, FromContainer(Request::class)]
    public Request $request;

    #[Override]
    public function title(): string
    {
        return self::nameOf($this->opened());
    }

    #[Override]
    protected function name(): string
    {
        return 'Workshop planner for the shop at the harbour and the two shops in the old town that close early';
    }

    #[Override]
    protected function wayBack(): Option
    {
        return new Some(ReadingLinkData::from(['label' => 'Books', 'href' => '/test-books']));
    }

    #[Override]
    protected function searchLabel(): Option
    {
        return new Some(self::SEARCH);
    }

    #[Override]
    protected function contents(): Option
    {
        $chapters = array_map(self::chapterOf(...), range(1, self::CHAPTERS));

        return new Some(ReadingContentsData::ofChapters($chapters));
    }

    #[Override]
    protected function article(): Option
    {
        $opened = $this->opened();
        $markdown = self::textOf($opened);
        $text = ReadingText::of($markdown, static fn (string $address): string => $address);

        return new Some(ReadingArticleData::from([
            'title' => Str::match('/^# (.+)$/m', $markdown),
            'summary' => $text->summary,
            'blocks' => $text->blocks,
            'outline' => $text->outline,
            'chapter' => self::chapterNameOf(intdiv($opened - 1, self::PAGES) + 1),
            'previous' => self::linkTo($opened - 1),
            'next' => self::linkTo($opened + 1),
        ]));
    }

    #[Override]
    protected function hitGroups(): array
    {
        $words = $this->request->string('words')->toString();
        $hit = ReadingHitData::from([
            'title' => self::hitTitleOf($words),
            'href' => self::ADDRESS.'/2',
            'owner' => self::nameOf(2),
        ]);

        return [new ReadingHitGroupData('', [$hit])];
    }

    /**
     * What the search calls what it finds with the words.
     */
    public static function hitTitleOf(string $words): string
    {
        return "About {$words}";
    }

    private function opened(): int
    {
        return (int) $this->request->route('page');
    }

    private static function chapterOf(int $chapter): ReadingChapterData
    {
        $last = $chapter * self::PAGES;
        $pages = array_map(
            self::linkOf(...),
            range($last - self::PAGES + 1, $last),
        );

        return ReadingChapterData::from(['label' => self::chapterNameOf($chapter), 'pages' => $pages]);
    }

    /**
     * @param  int  $page
     * @return Option<ReadingLinkData>
     */
    private static function linkTo(int $page): Option
    {
        $isThere = $page >= 1 && $page <= self::CHAPTERS * self::PAGES;

        return Option::when($isThere, self::linkOf($page));
    }

    private static function chapterNameOf(int $chapter): string
    {
        return $chapter === 2
            ? 'A booking, from the first call until somebody stands at the counter with the bike'
            : "Chapter {$chapter}";
    }

    /**
     * What the page is called.
     */
    public static function nameOf(int $page): string
    {
        return $page === 8
            ? 'When a slot is free on a day with only one mechanic, and a part that still has to be delivered'
            : "Page {$page}";
    }

    private static function textOf(int $page): string
    {
        $name = self::nameOf($page);
        $summary = self::SUMMARY;

        return <<<MARKDOWN
            # {$name}

            {$summary}

            | State | Next |
            |---|---|
            | Paid | Picking |
            | Picking | Packed |

            ## Minutes on a day

            A mechanic works 420 minutes a day.

            ## Parts first

            A repair that needs a part gets a day only when the part is there.
            MARKDOWN;
    }

    /**
     * The link to the page.
     */
    private static function linkOf(int $page): ReadingLinkData
    {
        return ReadingLinkData::from([
            'label' => self::nameOf($page),
            'href' => self::ADDRESS."/{$page}",
        ]);
    }
}
