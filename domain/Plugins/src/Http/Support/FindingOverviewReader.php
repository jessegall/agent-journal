<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Plugins\Data\FindingFileData;
use Domain\Plugins\Data\FindingFilterData;
use Domain\Plugins\Data\FindingLineData;
use Domain\Plugins\Data\FindingLocationData;
use Domain\Plugins\Data\FindingOverviewData;
use Domain\Plugins\Data\FindingTotalsData;
use Domain\Plugins\Data\OpenedFindingFileData;
use Domain\Plugins\Dto\FindingFilter;
use Domain\Plugins\Dto\FindingGroup;
use Domain\Plugins\Dto\RuleBook;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\PluginFinding;
use Domain\Plugins\Support\DeclarationReader;
use Domain\Plugins\Support\FindingReader;
use Domain\Plugins\Support\RuleBookReader;
use Domain\Plugins\Support\SnapshotFileReader;

/**
 * Reads the overview of what a check found: counted by rule and by folder, or by file, never all findings of a large
 * project under each other.
 */
final readonly class FindingOverviewReader
{
    /**
     * Up to how many findings also stand on the overview themselves.
     */
    private const int FEW = 50;

    /**
     * How many of the new findings the overview names.
     */
    private const int NEWEST_NAMED = 6;

    /**
     * The most findings of one file listed under it.
     */
    private const int LINES_LIMIT = 500;

    public function __construct(
        private FindingReader $findings,
        private FindingLineBuilder $lines,
        private FindingAddress $address,
        private RuleBookReader $books,
        private SnapshotFileReader $files,
        private DeclarationReader $declarations,
    ) {}

    /**
     * What the run found, or for one that did not end with a result the last run of its project that did; none when there
     * is no such run.
     *
     * @param  PluginCheckRun  $run
     * @return Option<FindingOverviewData>
     */
    public function read(PluginCheckRun $run): Option
    {
        return $this->shownFor($run)->map($this->overviewOf(...));
    }

    /**
     * The findings of the file the address names, with what each line belongs to; none when it names none.
     *
     * @param  PluginCheckRun  $run
     * @return Option<OpenedFindingFileData>
     */
    public function openedFile(PluginCheckRun $run): Option
    {
        $path = $this->address->openedFile();

        return $this->shownFor($run)
            ->flatMap(fn (PluginCheckRun $shown): Option => $path->map($this->fileOf($shown, ?)));
    }

    /**
     * The run whose findings the page of the run shows.
     *
     * @param  PluginCheckRun  $run
     * @return Option<PluginCheckRun>
     */
    private function shownFor(PluginCheckRun $run): Option
    {
        $withResult = [CheckRunState::Passed, CheckRunState::Findings, CheckRunState::Incomplete];

        if (in_array($run->state, $withResult, true)) {
            return new Some($run);
        }

        return $run->root->checkRuns()
            ->newestOfProject($run->project_id)
            ->where('reach', $run->reach)
            ->whereIn('state', $withResult)
            ->where('id', '<', $run->id)
            ->option();
    }

    /**
     * The findings of the run, narrowed by the address.
     */
    private function overviewOf(PluginCheckRun $run): FindingOverviewData
    {
        $filter = $this->address->filter();
        $book = $this->books->bookOf($run->release);
        $listed = $this->findings->sumOf($run, $filter);
        $byRule = $this->findings->byRule($run, $filter);

        return FindingOverviewData::from([
            'runId' => $run->id,
            'endedAt' => Option::fromValue($run->ended_at)
                ->map(static fn (CarbonImmutable $time): string => $time->toIso8601String()),
            'totals' => $this->totalsOf($run),
            'filter' => FindingFilterData::from($filter),
            'listed' => $listed->findings,
            'listedFiles' => $listed->files,
            'isByFile' => $this->address->isByFile(),
            'ruleChoices' => $this->lines->rulesOf($this->findings->byRule($run, $filter->withEveryRule()), $book),
            'folderChoices' => $this->lines->foldersOf($this->findings->byFolder($run, $filter->withEveryFolder())),
            'byRule' => $this->lines->ruleGroups($byRule, $book, $this->lines->goneFor($run, $filter)),
            'byFolder' => $this->lines->folderGroups($this->findings->byFolder($run, $filter)),
            'newest' => $this->newestOf($run, $filter, $book),
            'all' => $this->allOf($run, $filter, $listed, $book),
            'files' => $this->filesOf($run, $filter, $book),
        ]);
    }

    /**
     * The first new findings the filter leaves; empty for a run that was not compared.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  RuleBook  $book
     * @return list<FindingLocationData>
     */
    private function newestOf(PluginCheckRun $run, FindingFilter $filter, RuleBook $book): array
    {
        if (! $run->isCompared()) {
            return [];
        }

        $newest = $this->findings->firstOf($run, $filter->withNew(), self::NEWEST_NAMED);

        return $this->lines->locationsOf($newest, $book);
    }

    /**
     * Every finding the filter leaves when they are few; empty for more.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  FindingGroup  $listed
     * @param  RuleBook  $book
     * @return list<FindingLocationData>
     */
    private function allOf(PluginCheckRun $run, FindingFilter $filter, FindingGroup $listed, RuleBook $book): array
    {
        if ($listed->findings > self::FEW) {
            return [];
        }

        return $this->lines->locationsOf($this->findings->firstOf($run, $filter, self::FEW), $book);
    }

    /**
     * The files when the address lists by file; empty when it counts by rule and folder.
     *
     * @param  PluginCheckRun  $run
     * @param  FindingFilter  $filter
     * @param  RuleBook  $book
     * @return list<FindingFileData>
     */
    private function filesOf(PluginCheckRun $run, FindingFilter $filter, RuleBook $book): array
    {
        if (! $this->address->isByFile()) {
            return [];
        }

        $files = $this->findings->filesByFolder($run, $filter, $this->address->filesShown());

        return $this->lines->filesOf($run, $files, $book);
    }

    /**
     * What the run found in all, whatever the address narrows it to.
     */
    private function totalsOf(PluginCheckRun $run): FindingTotalsData
    {
        $every = new FindingFilter();
        $sum = $this->findings->sumOf($run, $every);

        return FindingTotalsData::from([
            'findings' => $sum->findings,
            'files' => $sum->files,
            'rules' => count($this->findings->byRule($run, $every)),
            'new' => Option::when($run->isCompared(), $sum->new),
            'gone' => Option::when($run->isCompared(), static fn (): int => array_sum($run->gone ?? [])),
        ]);
    }

    /**
     * The findings of the file the filter leaves.
     */
    private function fileOf(PluginCheckRun $run, string $path): OpenedFindingFileData
    {
        $filter = $this->address->filter()->withFiles(new Some([$path]));
        $findings = $this->findings->firstOf($run, $filter, self::LINES_LIMIT);
        $book = $this->books->bookOf($run->release);

        $lines = $findings->pluck('line')->values()->all();
        $names = $this->files->textOf($run, $path)->map($this->declarations->namesAt(?, $lines))->getOrElse([]);

        return OpenedFindingFileData::from([
            'path' => $path,
            'lines' => $findings->map(self::lineOf(?, $book, $names))->values()->all(),
        ]);
    }

    /**
     * One finding of a file.
     *
     * @param  PluginFinding  $finding
     * @param  RuleBook  $book
     * @param  array<int, string>  $names
     * @return FindingLineData
     */
    private static function lineOf(PluginFinding $finding, RuleBook $book, array $names): FindingLineData
    {
        return FindingLineData::of($finding, $book->nameOf($finding->rule), Option::fromArraysValue($names, $finding->line));
    }
}
