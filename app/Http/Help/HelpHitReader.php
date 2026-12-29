<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Help\HelpAddress;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpPage;
use App\Engine\Help\HelpSubject;
use App\Engine\Help\WordStartMatcher;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\Reading\ReadingHitData;
use App\Http\Data\Reading\ReadingHitGroupData;
use App\Http\Dto\SearchedPage;
use App\Http\Enums\HelpArea;
use App\Http\Support\ReadingHitReader;
use App\Mcp\ToolGroup;
use App\Mcp\ToolGroupCollector;
use Laravel\Mcp\Server\Tool;

/**
 * Finds the words somebody types in the help, in a group for each of its parts.
 */
final readonly class HelpHitReader
{
    public function __construct(
        private ReadingHitReader $hits,
        private HelpLibrary $library,
        private ToolGroupCollector $tools,
        private HelpFronts $fronts,
    ) {}

    /**
     * What holds the words in each part of the help, the best first.
     *
     * @param  string  $words
     * @return list<ReadingHitGroupData>
     */
    public function groupsWith(string $words): array
    {
        $matcher = WordStartMatcher::of($words);
        $subjects = array_map(self::pagesOf(...), $this->frontFirst($this->library->subjects()));
        $guide = array_map(self::searched(...), $this->library->guide()->pages());

        $subjectHits = $this->hits->hitsIn(array_merge(...$subjects), $matcher);
        $guideHits = $this->hits->hitsIn($guide, $matcher);

        return [
            ReadingHitGroupData::from([
                'label' => HelpArea::Subjects->label(),
                'hits' => $subjectHits,
            ]),
            ReadingHitGroupData::from([
                'label' => HelpArea::Guide->label(),
                'hits' => $guideHits,
            ]),
            ReadingHitGroupData::from([
                'label' => HelpArea::Tools->label(),
                'hits' => $this->toolsWith($matcher),
            ]),
        ];
    }

    /**
     * The subjects of the fronts, then the others.
     *
     * @param  list<HelpSubject>  $subjects
     * @return list<HelpSubject>
     */
    private function frontFirst(array $subjects): array
    {
        $front = array_filter($subjects, $this->fronts->holds(...));
        $behind = array_filter($subjects, fn (HelpSubject $subject): bool => ! $this->fronts->holds($subject));

        return [...$front, ...$behind];
    }

    /**
     * The pages of the subject to search, each under its title.
     *
     * @param  HelpSubject  $subject
     * @return list<SearchedPage>
     */
    private static function pagesOf(HelpSubject $subject): array
    {
        $owner = new Some($subject->title);

        return array_map(self::searched(?, $owner), $subject->pages);
    }

    /**
     * The page to search, under what it belongs to.
     *
     * @param  HelpPage  $page
     * @param  Option<string>  $owner
     * @return SearchedPage
     */
    private static function searched(HelpPage $page, Option $owner = new None()): SearchedPage
    {
        return new SearchedPage($page->title, $page->body(), HelpAddress::of($page), $owner);
    }

    /**
     * The tools whose name or description holds the words, those named by them first, each under its group.
     *
     * @param  WordStartMatcher  $matcher
     * @return list<ReadingHitData>
     */
    private function toolsWith(WordStartMatcher $matcher): array
    {
        $named = [];
        $described = [];

        foreach ($this->tools->groups() as $group) {
            foreach ($group->tools as $tool) {
                if ($matcher->matches($tool->name())) {
                    $named[] = self::hitOfTool($tool, $group, $matcher);
                } elseif ($matcher->matches($tool->description())) {
                    $described[] = self::hitOfTool($tool, $group, $matcher);
                }
            }
        }

        return [...$named, ...$described];
    }

    /**
     * The hit of a tool, with what it does.
     */
    private static function hitOfTool(Tool $tool, ToolGroup $group, WordStartMatcher $matcher): ReadingHitData
    {
        $href = route('help.tools.show', $tool->name());
        $excerpt = $matcher->excerptIn($tool->description());

        return ReadingHitData::from([
            'title' => $tool->name(),
            'href' => $href,
            'excerpt' => $excerpt,
            'owner' => $group->title,
            'isName' => true,
        ]);
    }
}
