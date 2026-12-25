<?php

declare(strict_types=1);

namespace App\Engine\Help;

/**
 * Searches the help: every typed word has to be the start of a word in the same part of a page.
 */
final readonly class HelpSearch
{
    public function __construct(private HelpLibrary $library) {}

    /**
     * The parts of the pages of the subjects that hold the words, those named by them first.
     *
     * @param  string  $words
     * @return list<HelpFind>
     */
    public function inSubjects(string $words): array
    {
        $pages = array_map(static fn (HelpSubject $subject): array => $subject->pages, $this->library->subjects());

        return $this->in(array_merge(...$pages), $words);
    }

    /**
     * The parts of the guide that hold the words, those named by them first.
     *
     * @param  string  $words
     * @return list<HelpFind>
     */
    public function inGuide(string $words): array
    {
        return $this->in($this->library->guide()->pages(), $words);
    }

    /**
     * The parts of the pages that hold the words, those named by them first.
     *
     * @param  list<HelpPage>  $pages
     * @param  string  $words
     * @return list<HelpFind>
     */
    private function in(array $pages, string $words): array
    {
        $matcher = WordStartMatcher::of($words);
        $found = [];

        foreach ($pages as $page) {
            array_push($found, ...self::findsIn($page, $matcher));
        }

        usort($found, static fn (HelpFind $one, HelpFind $other): int => $other->isNamed <=> $one->isNamed);

        return $found;
    }

    /**
     * The parts of the page that hold the words; its title counts for the text above its first heading.
     *
     * @param  HelpPage  $page
     * @param  WordStartMatcher  $matcher
     * @return list<HelpFind>
     */
    private static function findsIn(HelpPage $page, WordStartMatcher $matcher): array
    {
        $found = [];

        foreach ($page->sections() as $section) {
            $name = $section->heading->getOrElse($page->title);

            if ($matcher->matches("{$name}\n{$section->words()}")) {
                $found[] = new HelpFind($page, $section, $matcher->matches($name));
            }
        }

        return $found;
    }
}
