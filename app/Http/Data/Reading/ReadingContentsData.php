<?php

declare(strict_types=1);

namespace App\Http\Data\Reading;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The contents beside a reading page: the parts of the whole, and the chapters of the open part with their pages.
 */
#[TypeScript]
final class ReadingContentsData extends JournalData
{
    /**
     * From how many pages on each closed chapter says how many it holds.
     */
    private const int COUNTED_FROM = 30;

    /**
     * @param  list<ReadingChapterData>  $chapters
     * @param  list<ReadingSectionData>  $sections
     * @param  Option<ReadingChapterData>  $overview  the entry above the chapters that leads to all of them on one page
     * @param  Option<string>  $chaptersLabel
     * @param  bool  $hasNames  whether the pages are names from code, which show in its letters
     */
    public function __construct(
        #[DataCollectionOf(ReadingChapterData::class)]
        public readonly array $chapters,
        #[DataCollectionOf(ReadingSectionData::class)]
        public readonly array $sections = [],
        public readonly Option $overview = new None(),
        public readonly Option $chaptersLabel = new None(),
        public readonly bool $hasNames = false,
    ) {}

    /**
     * Whether there are so many pages that a reader wants to know where they are among them.
     */
    public static function isLong(int $pages): bool
    {
        return $pages >= self::COUNTED_FROM;
    }

    /**
     * The contents of chapters that fold, each counted once there are so many pages that a reader wants to know.
     *
     * @param  list<ReadingChapterData>  $chapters
     * @param  list<ReadingSectionData>  $sections
     * @return self
     */
    public static function ofChapters(array $chapters, array $sections = []): self
    {
        $counts = array_map(static fn (ReadingChapterData $chapter): int => count($chapter->pages), $chapters);
        $pages = array_sum($counts);

        if (! self::isLong($pages)) {
            return new self($chapters, $sections);
        }

        $counted = array_map(
            static fn (ReadingChapterData $chapter): ReadingChapterData => $chapter->counted(),
            $chapters,
        );

        return new self($counted, $sections);
    }
}
