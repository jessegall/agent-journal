<?php

declare(strict_types=1);

namespace App\Engine\Help;

use App\Engine\Options\Option;

/**
 * The guide for those who build extensions: the page that opens it, then its chapters.
 */
final readonly class HelpGuide
{
    /**
     * What the guide is called in the id of its pages.
     */
    public const string KEY = 'guide';

    /**
     * What the page that opens the guide is called in an address.
     */
    public const string OPENING = 'overview';

    /**
     * @param  HelpPage  $opening
     * @param  list<HelpChapter>  $chapters
     */
    public function __construct(public HelpPage $opening, public array $chapters) {}

    /**
     * Every page in the order they are read.
     *
     * @return non-empty-list<HelpPage>
     */
    public function pages(): array
    {
        $ofChapters = array_map(static fn (HelpChapter $chapter): array => $chapter->pages, $this->chapters);

        return array_merge([$this->opening], ...$ofChapters);
    }

    /**
     * The page with the name; none for a name the guide does not have.
     *
     * @param  string  $name
     * @return Option<HelpPage>
     */
    public function pageNamed(string $name): Option
    {
        return Option::fromValue(array_find($this->pages(), static fn (HelpPage $page): bool => $page->name === $name));
    }

    /**
     * The chapter the page stands in; none for the page that opens the guide.
     *
     * @param  HelpPage  $page
     * @return Option<HelpChapter>
     */
    public function chapterOf(HelpPage $page): Option
    {
        $holds = static fn (HelpChapter $chapter): bool => array_any(
            $chapter->pages,
            static fn (HelpPage $one): bool => $one->name === $page->name,
        );

        return Option::fromValue(array_find($this->chapters, $holds));
    }
}
