<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Data\FindingChoiceData;
use Domain\Plugins\Data\FindingFileData;
use Domain\Plugins\Data\FindingGroupData;
use Domain\Plugins\Data\FindingLocationData;
use Domain\Plugins\Data\FindingTaskData;
use Domain\Plugins\Dto\FindingFile;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Dto\FindingGroup;
use Domain\Plugins\Dto\RuleBook;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Support\FindingTaskReader;
use Illuminate\Support\Collection;

/**
 * Turns the counted findings of a check into the lines the pages show, with the names its plugin gives the rules.
 */
final readonly class FindingLineBuilder
{
    public function __construct(private FindingTaskReader $tasks) {}

    /**
     * The rules, each with how many findings it has.
     *
     * @param  list<FindingGroup>  $groups
     * @param  RuleBook  $book
     * @return list<FindingChoiceData>
     */
    public function rulesOf(array $groups, RuleBook $book): array
    {
        return array_map(
            static fn (FindingGroup $group): FindingChoiceData => self::ruleOf($group->name, $group->findings, $book),
            $groups,
        );
    }

    /**
     * The folders, each with how many findings it has.
     *
     * @param  list<FindingGroup>  $groups
     * @return list<FindingChoiceData>
     */
    public function foldersOf(array $groups): array
    {
        return array_map(static fn (FindingGroup $group): FindingChoiceData => FindingChoiceData::from([
            'value' => $group->name,
            'label' => self::folderName($group->name),
            'count' => $group->findings,
        ]), $groups);
    }

    /**
     * The findings of each rule with those that are new and gone. The gone ones are only known for a whole rule.
     *
     * @param  list<FindingGroup>  $groups
     * @param  RuleBook  $book
     * @param  Option<array<string, int>>  $gone
     * @return list<FindingGroupData>
     */
    public function ruleGroups(array $groups, RuleBook $book, Option $gone = new None()): array
    {
        return array_map(static fn (FindingGroup $group): FindingGroupData => FindingGroupData::from([
            'value' => $group->name,
            'label' => $book->nameOf($group->name),
            'count' => $group->findings,
            'new' => $group->new,
            'gone' => self::goneOf($group->name, $gone),
        ]), $groups);
    }

    /**
     * The findings of each folder.
     *
     * @param  list<FindingGroup>  $groups
     * @return list<FindingGroupData>
     */
    public function folderGroups(array $groups): array
    {
        return array_map(static fn (FindingGroup $group): FindingGroupData => FindingGroupData::from([
            'value' => $group->name,
            'label' => self::folderName($group->name),
            'count' => $group->findings,
            'new' => $group->new,
        ]), $groups);
    }

    /**
     * The findings themselves.
     *
     * @param  Collection<int, PluginFinding>  $findings
     * @param  RuleBook  $book
     * @return list<FindingLocationData>
     */
    public function locationsOf(Collection $findings, RuleBook $book): array
    {
        return $findings
            ->map(static fn (PluginFinding $finding): FindingLocationData => FindingLocationData::from([
                'id' => $finding->id,
                'path' => $finding->path,
                'line' => $finding->line,
                'rule' => $book->nameOf($finding->rule),
            ]))
            ->values()
            ->all();
    }

    /**
     * The files, each with its rules and the open task that is about it.
     *
     * @param  PluginCheckRun  $run
     * @param  list<FindingFile>  $files
     * @param  RuleBook  $book
     * @return list<FindingFileData>
     */
    public function filesOf(PluginCheckRun $run, array $files, RuleBook $book): array
    {
        $marks = $this->tasks->openIn($run);
        $lines = [];

        foreach ($files as $file) {
            $lines[] = FindingFileData::from([
                'path' => $file->path,
                'folder' => $file->folder,
                'count' => $file->findings,
                'firstId' => $file->firstId,
                'rules' => self::rulesIn($file, $book),
                'task' => Option::fromValue($marks[$file->path] ?? null)->map(FindingTaskData::from(...)),
            ]);
        }

        return $lines;
    }

    /**
     * How many findings of each rule are gone since the check before, when the filter leaves whole rules and the two could
     * be compared.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @return Option<array<string, int>>
     */
    public function goneFor(PluginCheckRun $run, FindingFilter $filter): Option
    {
        /**
         * @var array<string, int> $gone
         */
        $gone = $run->gone ?? [];

        return Option::when($run->isCompared() && ! $filter->isNarrowedInRule(), $gone);
    }

    /**
     * How many findings of the rule are gone; none when that is not known.
     *
     * @param  string  $code
     * @param  Option<array<string, int>>  $gone
     * @return Option<int>
     */
    private static function goneOf(string $code, Option $gone = new None()): Option
    {
        return $gone->map(static fn (array $rules): int => $rules[$code] ?? 0);
    }

    /**
     * The rules of the file, each with how many findings of it the file has.
     *
     * @param  FindingFile  $file
     * @param  RuleBook  $book
     * @return list<FindingChoiceData>
     */
    private static function rulesIn(FindingFile $file, RuleBook $book): array
    {
        $rules = [];

        foreach ($file->rules as $code => $count) {
            $rules[] = self::ruleOf((string) $code, $count, $book);
        }

        return $rules;
    }

    /**
     * One rule with how many findings it has.
     */
    private static function ruleOf(string $code, int $count, RuleBook $book): FindingChoiceData
    {
        return FindingChoiceData::ofRule($book->ruleOf($code), $count);
    }

    /**
     * The folder as a page names it.
     */
    private static function folderName(string $folder): string
    {
        if ($folder === PluginFinding::NO_FOLDER) {
            return __('plugins.values.no_folder');
        }

        return $folder;
    }
}
