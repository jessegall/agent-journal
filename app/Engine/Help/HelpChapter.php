<?php

declare(strict_types=1);

namespace App\Engine\Help;

/**
 * A chapter of the guide for those who build extensions: its name and its pages, in the order they are read.
 */
final readonly class HelpChapter
{
    /**
     * @param  string  $title
     * @param  non-empty-list<HelpPage>  $pages
     */
    public function __construct(public string $title, public array $pages) {}

    /**
     * Whether the page stands in the chapter.
     */
    public function holds(HelpPage $page): bool
    {
        return array_any($this->pages, static fn (HelpPage $held): bool => $held->name === $page->name);
    }
}
