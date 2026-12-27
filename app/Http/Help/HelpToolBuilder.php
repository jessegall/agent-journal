<?php

declare(strict_types=1);

namespace App\Http\Help;

use App\Engine\Help\HelpAddress;
use App\Engine\Help\HelpLibrary;
use App\Engine\Help\HelpSubject;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\Help\HelpToolData;
use App\Http\Data\Help\HelpToolGroupData;
use App\Http\Data\Help\HelpToolLineData;
use App\Http\Data\Help\MissingToolData;
use App\Http\Data\Reading\ReadingLinkData;
use App\Mcp\ToolAnswerReader;
use App\Mcp\ToolGroup;
use App\Mcp\ToolGroupCollector;
use App\Mcp\ToolSchema;
use Laravel\Mcp\Server\Tool;

/**
 * Makes the pages about the tools out of the tools themselves, so none of it is kept or can be out of date.
 */
final readonly class HelpToolBuilder
{
    /**
     * How many tools with a name close to one that is gone are shown.
     */
    private const int SIMILAR_LIMIT = 3;

    public function __construct(
        private ToolGroupCollector $tools,
        private HelpLibrary $library,
        private ToolFieldBuilder $fields,
        private ToolTextLinker $texts,
        private ToolAnswerReader $answers,
    ) {}

    /**
     * Every tool, in the groups they belong to.
     *
     * @return list<HelpToolGroupData>
     */
    public function groups(): array
    {
        return array_map(self::groupDataOf(...), $this->tools->groups());
    }

    /**
     * The page about the tool with the name; none for a tool that is not there.
     *
     * @param  string  $name
     * @return Option<HelpToolData>
     */
    public function toolNamed(string $name): Option
    {
        return $this->tools->groupWith($name)->flatMap(
            fn (ToolGroup $group): Option => $group->toolNamed($name)->map($this->toolOf(?, $group)),
        );
    }

    /**
     * What there is to say of a tool that is not there: the tools whose name is closest to it.
     */
    public function missing(string $name): MissingToolData
    {
        $ofGroups = array_map(static fn (ToolGroup $group): array => $group->tools, $this->tools->groups());
        $tools = array_merge(...$ofGroups);

        usort(
            $tools,
            static fn (Tool $first, Tool $second): int => levenshtein($name, $first->name())
                <=> levenshtein($name, $second->name()),
        );

        $similar = array_map(self::lineOf(...), array_slice($tools, 0, self::SIMILAR_LIMIT));

        return MissingToolData::from([
            'name' => $name,
            'listHref' => route('help.tools'),
            'similar' => $similar,
        ]);
    }

    /**
     * The page about the tool of the group.
     */
    private function toolOf(Tool $tool, ToolGroup $group): HelpToolData
    {
        $description = $this->texts->htmlOf($tool->description());
        $fields = $this->fields->fieldsOf(ToolSchema::of($tool));
        $answer = $this->answers->answerOf($tool)->map($this->fields->answerOf(...));
        $related = $this->library->subjectOf($group->key)->map(self::linkTo(...));

        return HelpToolData::from([
            'name' => $tool->name(),
            'description' => $description,
            'fields' => $fields,
            'answer' => $answer,
            'related' => [...$related],
        ]);
    }

    /**
     * The group with each of its tools as a line.
     */
    private static function groupDataOf(ToolGroup $group): HelpToolGroupData
    {
        $href = HelpContentsBuilder::addressOfGroup($group);
        $tools = array_map(self::lineOf(...), $group->tools);

        return HelpToolGroupData::from([
            'key' => $group->key,
            'title' => $group->title,
            'href' => $href,
            'tools' => $tools,
        ]);
    }

    /**
     * The link to the first page about the subject.
     */
    private static function linkTo(HelpSubject $subject): ReadingLinkData
    {
        $page = $subject->pages[0];

        return ReadingLinkData::from([
            'label' => $page->title,
            'href' => HelpAddress::of($page),
            'icon' => Icon::Documents,
            'note' => $subject->title,
        ]);
    }

    /**
     * The tool as a line of a list.
     */
    private static function lineOf(Tool $tool): HelpToolLineData
    {
        return HelpToolLineData::from([
            'name' => $tool->name(),
            'description' => $tool->description(),
            'href' => route('help.tools.show', $tool->name()),
        ]);
    }
}
