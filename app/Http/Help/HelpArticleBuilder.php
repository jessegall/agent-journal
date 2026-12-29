<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\NavigationItem;
use App\Engine\Help\HelpChapter;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpPage;
use App\Engine\Help\HelpSubject;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\Reading\ReadingArticleData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Http\Support\ReadingText;
use App\Mcp\ToolGroup;
use App\Mcp\ToolGroupCollector;

/**
 * Makes a page of the help ready to read: its text with its links led to where they open, and what belongs beside it.
 */
final readonly class HelpArticleBuilder
{
    public function __construct(
        private HelpLibrary $library,
        private HelpLinkReader $links,
        private ToolGroupCollector $tools,
        private DomainRegistry $domains,
        private HelpFronts $fronts,
    ) {}

    /**
     * The page about the subject, with the pages before and after it among all subjects.
     */
    public function ofSubject(HelpSubject $subject, HelpPage $page): ReadingArticleData
    {
        $pages = array_merge(
            ...array_map(static fn (HelpSubject $each): array => $each->pages, $this->library->subjects()),
        );

        $chapter = new Some($this->pathTo($subject));

        return $this->articleOf($page, $pages, $this->relatedTo($subject), $chapter);
    }

    /**
     * What stands above a page of the subject: its title, under that of the journal when it stands behind a front.
     */
    private function pathTo(HelpSubject $subject): string
    {
        if (! $this->fronts->exist() || $this->fronts->holds($subject)) {
            return $subject->title;
        }

        return __('core.http.help.journal_path', ['subject' => $subject->title]);
    }

    /**
     * The page of the guide, with the pages before and after it.
     */
    public function ofGuide(HelpPage $page): ReadingArticleData
    {
        $guide = $this->library->guide();
        $chapter = $guide->chapterOf($page)->map(static fn (HelpChapter $chapter): string => $chapter->title);

        return $this->articleOf($page, $guide->pages(), [], $chapter);
    }

    /**
     * The text of the page as it is read, its links led to where they open.
     */
    public function textOf(HelpPage $page): ReadingText
    {
        return ReadingText::of($page->text, $this->links->addressOf(?, $page));
    }

    /**
     * The page to read under the name of its chapter.
     *
     * @param  HelpPage  $page
     * @param  list<HelpPage>  $pages  those it stands among, in the order they are read
     * @param  list<ReadingLinkData>  $related
     * @param  Option<string>  $chapter
     * @return ReadingArticleData
     */
    private function articleOf(
        HelpPage $page,
        array $pages,
        array $related,
        Option $chapter = new None(),
    ): ReadingArticleData {
        $text = $this->textOf($page);
        $ids = array_map(static fn (HelpPage $each): string => $each->id(), $pages);
        $at = (int) array_search($page->id(), $ids, true);
        $previous = self::linkTo($pages, $at - 1);
        $next = self::linkTo($pages, $at + 1);

        return ReadingArticleData::from([
            'title' => $page->title,
            'blocks' => $text->blocks,
            'outline' => $text->outline,
            'chapter' => $chapter,
            'summary' => $text->summary,
            'related' => $related,
            'previous' => $previous,
            'next' => $next,
        ]);
    }

    /**
     * The link to the page at the place among the pages; none before the first and after the last.
     *
     * @param  list<HelpPage>  $pages
     * @param  int  $at
     * @return Option<ReadingLinkData>
     */
    private static function linkTo(array $pages, int $at): Option
    {
        return Option::fromValue($pages[$at] ?? null)->map(HelpContentsBuilder::linkTo(...));
    }

    /**
     * What belongs to the subject elsewhere: the tools of its domain, and the page of it in the journal.
     *
     * @param  HelpSubject  $subject
     * @return list<ReadingLinkData>
     */
    private function relatedTo(HelpSubject $subject): array
    {
        $tools = $this->tools->groupOf($subject->key)->map(self::linkToTools(?, $subject));

        $page = $this->domains->listedOf($subject->key)
            ->filter(fn (Domain $domain): bool => $this->domains->runs($domain::class))
            ->flatMap(self::firstPageOf(...))
            ->map(self::linkToPage(?, $subject));

        return [...$tools, ...$page];
    }

    /**
     * The link to the tools of the subject, with how many there are.
     */
    private static function linkToTools(ToolGroup $group, HelpSubject $subject): ReadingLinkData
    {
        $count = count($group->tools);

        return ReadingLinkData::from([
            'label' => __('core.http.help.article.tools_of', ['subject' => $subject->title]),
            'href' => HelpContentsBuilder::addressOfGroup($group),
            'icon' => Icon::Code,
            'note' => trans_choice('core.http.help.tool_count', $count),
        ]);
    }

    /**
     * The link that opens the page of the subject in the journal.
     */
    private static function linkToPage(NavigationItem $page, HelpSubject $subject): ReadingLinkData
    {
        $href = route($page->entryRoute->getOrElse($page->routeName));

        return ReadingLinkData::from([
            'label' => __('core.http.help.article.open', ['subject' => $subject->title]),
            'href' => $href,
            'icon' => Icon::Continue,
        ]);
    }

    /**
     * The first page the domain has in the navigation; none for a domain without one.
     *
     * @param  Domain  $domain
     * @return Option<NavigationItem>
     */
    private static function firstPageOf(Domain $domain): Option
    {
        foreach ($domain->navigation()->entries as $entry) {
            foreach ($entry->members() as $member) {
                if ($member instanceof NavigationItem) {
                    return new Some($member);
                }
            }
        }

        return new None();
    }
}
