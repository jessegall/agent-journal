<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Data\FindingCodeData;
use Domain\Plugins\Data\FindingFilterData;
use Domain\Plugins\Data\FindingListData;
use Domain\Plugins\Data\FindingMarkData;
use Domain\Plugins\Data\FindingRuleData;
use Domain\Plugins\Data\OpenFindingData;
use Domain\Plugins\Dto\FindingFile;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Dto\FindingStep;
use Domain\Plugins\Dto\RuleBook;
use Domain\Plugins\Dto\RuleDescription;
use Domain\Plugins\Dto\RuleSkill;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Support\DeclarationReader;
use Domain\Plugins\Support\FindingReader;
use Domain\Plugins\Support\FindingWalk;
use Domain\Plugins\Support\RuleBookReader;
use Domain\Plugins\Support\SnapshotFileReader;

/**
 * Reads the page the findings of a check are gone through on: the files with the most first, the rule they are of, and
 * the one that is open in the code of its file.
 */
final readonly class FindingListReader
{
    /**
     * The most findings of one file marked in its code.
     */
    private const int MARKS_LIMIT = 1000;

    public function __construct(
        private FindingReader $findings,
        private FindingWalk $walk,
        private FindingLineBuilder $lines,
        private FindingAddress $address,
        private RuleBookReader $books,
        private SnapshotFileReader $files,
        private DeclarationReader $declarations,
    ) {}

    /**
     * The findings the address names. Without one that is open it shows the rule, or the first finding when there is
     * more than one rule to show.
     */
    public function read(PluginCheckRun $run): FindingListData
    {
        $filter = $this->address->filter();
        $book = $this->books->bookOf($run->release);
        $sum = $this->findings->sumOf($run, $filter);
        $files = $this->findings->fullestFiles($run, $filter, $this->address->filesShown());
        $first = self::firstIdOf($files);
        $openId = $this->openedId($filter, $first);

        return FindingListData::from([
            'pluginId' => $run->plugin_id,
            'runId' => $run->id,
            'title' => self::titleOf($filter, $book),
            'count' => $sum->findings,
            'total' => $run->findings_count,
            'filter' => FindingFilterData::from($filter),
            'rule' => $filter->onlyRule()
                ->map($book->ruleOf(...))
                ->map($this->ruleDataOf($run, $filter, ?)),
            'files' => $this->lines->filesOf($run, $files, $book),
            'fileCount' => $sum->files,
            'folders' => $this->lines->folderGroups($this->findings->byFolder($run, $filter)),
            'firstId' => $first,
            'open' => $openId->flatMap($this->openAt($run, $filter, ?, $book)),
        ]);
    }

    /**
     * The code of the file the open finding is in, with what each line with a finding belongs to; none when none is open.
     *
     * @param  PluginCheckRun  $run
     * @return Option<FindingCodeData>
     */
    public function codeOf(PluginCheckRun $run): Option
    {
        $filter = $this->address->filter();
        $first = self::firstIdOf($this->findings->fullestFiles($run, $filter, 1));

        return $this->openedId($filter, $first)
            ->flatMap($this->findings->findingOf($run, ?))
            ->map(fn (PluginFinding $finding): FindingCodeData => $this->codeIn($run, $finding->path));
    }

    /**
     * The code of the file, as the check read it.
     */
    private function codeIn(PluginCheckRun $run, string $path): FindingCodeData
    {
        $text = $this->files->textOf($run, $path);
        $marks = $this->findings->firstOf($run, new FindingFilter(files: new Some([$path])), self::MARKS_LIMIT);
        $lines = $marks->pluck('line')->values()->all();

        return FindingCodeData::from([
            'path' => $path,
            'text' => $text,
            'names' => $text->map($this->declarations->namesAt(?, $lines))->getOrElse([]),
        ]);
    }

    /**
     * The id of the finding that is open: the one the address names, or the first when no single rule can be shown.
     *
     * @param  FindingFilter  $filter
     * @param  Option<string>  $first
     * @return Option<string>
     */
    private function openedId(FindingFilter $filter, Option $first = new None()): Option
    {
        $named = $this->address->openedFinding();

        if ($filter->onlyRule()->isDefined()) {
            return $named;
        }

        return $named->orElse($first);
    }

    /**
     * The id of the first finding of the first file; none without files.
     *
     * @param  list<FindingFile>  $files
     * @return Option<string>
     */
    private static function firstIdOf(array $files): Option
    {
        return Option::fromValue(array_first($files))->map(static fn (FindingFile $file): string => $file->firstId);
    }

    /**
     * The finding with its position in the walk; none when the filter leaves it out.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  string  $findingId
     * @param  RuleBook  $book
     * @return Option<OpenFindingData>
     */
    private function openAt(PluginCheckRun $run, FindingFilter $filter, string $findingId, RuleBook $book): Option
    {
        $found = $this->findings->findingOf($run, $findingId);

        return $this->walk->stepAt($run, $filter, $findingId)
            ->flatMap(fn (FindingStep $step): Option => $found->map($this->openOf($run, $filter, ?, $step, $book)));
    }

    /**
     * The open finding with every other of its file.
     */
    private function openOf(
        PluginCheckRun $run,
        FindingFilter $filter,
        PluginFinding $finding,
        FindingStep $step,
        RuleBook $book,
    ): OpenFindingData {
        $files = new Some([$finding->path]);
        $shown = $this->findings->firstOf($run, $filter->withFiles($files), self::MARKS_LIMIT);
        $listed = $shown->pluck('id')->values()->all();
        $marks = $this->findings->firstOf($run, new FindingFilter(files: $files), self::MARKS_LIMIT);

        return OpenFindingData::from([
            'id' => $finding->id,
            'path' => $finding->path,
            'line' => $finding->line,
            'isNew' => $finding->is_new === true,
            'text' => $finding->text,
            'rule' => $this->ruleDataOf($run, $filter, $book->ruleOf($finding->rule)),
            'position' => $step->position,
            'count' => $step->count,
            'previousId' => $step->previousId,
            'nextId' => $step->nextId,
            'nextFileId' => $step->nextFileId,
            'marks' => $marks->map(self::markOf(?, $listed, $book))->values()->all(),
        ]);
    }

    /**
     * One finding as its line in the code is marked.
     *
     * @param  PluginFinding  $finding
     * @param  list<string>  $listed  the ids of those the filter leaves
     * @param  RuleBook  $book
     * @return FindingMarkData
     */
    private static function markOf(PluginFinding $finding, array $listed, RuleBook $book): FindingMarkData
    {
        return FindingMarkData::from([
            'id' => $finding->id,
            'line' => $finding->line,
            'code' => $finding->rule,
            'rule' => $book->nameOf($finding->rule),
            'isListed' => in_array($finding->id, $listed, true),
            'isNew' => $finding->is_new === true,
            'text' => $finding->text,
        ]);
    }

    /**
     * The rule with what the filter leaves of it.
     */
    private function ruleDataOf(PluginCheckRun $run, FindingFilter $filter, RuleDescription $rule): FindingRuleData
    {
        $ofRule = $filter->withRule($rule->code);
        $sum = $this->findings->sumOf($run, $ofRule);

        return FindingRuleData::from([
            'code' => $rule->code,
            'name' => $rule->name,
            'meaning' => $rule->meaning,
            'repair' => $rule->repair,
            'skill' => $rule->skill->map(static fn (RuleSkill $skill): string => $skill->title),
            'wrong' => $rule->wrong,
            'right' => $rule->right,
            'count' => $sum->findings,
            'files' => $sum->files,
            'new' => $sum->new,
            'gone' => FindingLineBuilder::goneOf($rule->code, $this->lines->goneFor($run, $ofRule)),
        ]);
    }

    /**
     * What the findings have in common, as the list is called.
     */
    private static function titleOf(FindingFilter $filter, RuleBook $book): string
    {
        $all = $filter->isNew ? __('plugins.values.new') : __('plugins.values.findings');

        return $filter->onlyRule()->map($book->nameOf(...))->orElse($filter->folder)->getOrElse($all);
    }
}
