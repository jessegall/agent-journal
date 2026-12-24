<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Data\CheckProgressData;
use Domain\Plugins\Data\PluginCoverageData;
use Domain\Plugins\Data\PluginMissedFilesData;
use Domain\Plugins\Data\PluginSkippedRuleData;
use Domain\Plugins\Dto\CheckCoverage;
use Domain\Plugins\Dto\RuleBook;
use Domain\Plugins\Dto\SkippedRule;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\RuleBookReader;
use Illuminate\Support\Collection;

/**
 * Reads how far a check run came in the lines of its page.
 */
final readonly class RunReportReader
{
    /**
     * How many of the files left out for one reason are named.
     */
    private const int NAMED_FILES = 5;

    /**
     * How many of the folders nothing was checked in are named.
     */
    private const int NAMED_FOLDERS = 20;

    public function __construct(private CheckReasonTranslator $words, private RuleBookReader $books) {}

    /**
     * How far the run came; none for a run that reported nothing of it.
     *
     * @param  PluginCheckRun  $run
     * @return Option<PluginCoverageData>
     */
    public function coverageOf(PluginCheckRun $run): Option
    {
        $coverage = CheckCoverage::fromStored($run->coverage);

        if ($coverage->isEmpty()) {
            return new None();
        }

        $book = $this->books->bookOf($run->release);
        $skippedOf = $this->skippedOf(?, $book);
        $missedRules = $coverage->missedRules();
        $missed = $missedRules->flatMap(static fn (SkippedRule $skipped): array => [...$skipped->rule])->unique();
        $missedFiles = $coverage->missedFiles();

        $checked = $coverage->checkedRules->diff($missed)->map($book->nameOf(...))->sort()->values()->all();

        return new Some(PluginCoverageData::from([
            'checked' => $checked,
            'missed' => $missed->count(),
            'missedFiles' => $missedFiles->flatten()->count(),
            'skippedFiles' => $missedFiles->map($this->missedFilesOf(...))->values()->all(),
            'skipped' => $missedRules->map($skippedOf)->all(),
            'leftOut' => $coverage->leftOutRules()->map($skippedOf)->all(),
        ]));
    }

    /**
     * Whether the run gave a report without a look at every file and rule it meant to look at.
     */
    public function isPartial(PluginCheckRun $run): bool
    {
        $coverage = CheckCoverage::fromStored($run->coverage);

        return $run->state->is(CheckRunState::Incomplete)
            || $coverage->missedFiles()->isNotEmpty()
            || $coverage->missedRules()->isNotEmpty();
    }

    /**
     * How many of its rules the run checked.
     */
    public function rulesOf(PluginCheckRun $run): CheckProgressData
    {
        $coverage = CheckCoverage::fromStored($run->coverage);
        $missed = $coverage->missedRules()->flatMap(static fn (SkippedRule $skipped): array => [...$skipped->rule])->unique();
        $checked = $coverage->checkedRules->diff($missed)->count();

        return CheckProgressData::of($checked, $checked + $missed->count());
    }

    /**
     * How many of its files the run checked.
     */
    public function filesOf(PluginCheckRun $run): CheckProgressData
    {
        $coverage = CheckCoverage::fromStored($run->coverage);
        $checked = $coverage->checkedFiles();

        return CheckProgressData::of($checked, $checked + $coverage->missedFiles()->flatten()->count());
    }

    /**
     * The folders the run looked at no file of, although it meant to.
     *
     * @param  PluginCheckRun  $run
     * @return list<string>
     */
    public function missedFoldersOf(PluginCheckRun $run): array
    {
        return CheckCoverage::fromStored($run->coverage)->missedFolders()->take(self::NAMED_FOLDERS)->values()->all();
    }

    /**
     * Why the whole run failed or fell short, in words; none when it did not. A run that left out some files says why it
     * left out the most of them.
     *
     * @param  PluginCheckRun  $run
     * @return Option<string>
     */
    public function reasonOf(PluginCheckRun $run): Option
    {
        $coverage = CheckCoverage::fromStored($run->coverage);
        $ofFiles = Option::fromValue($coverage->missedFiles()->keys()->first())->map(strval(...));
        $ofRules = $coverage->missedRules()->flatMap(static fn (SkippedRule $skipped): array => [...$skipped->reason]);

        return Option::fromValue($run->reason)
            ->orElse($coverage->reason)
            ->orElse($ofFiles)
            ->orElse(Option::fromValue($ofRules->first()))
            ->map($this->words->reason(...));
    }

    /**
     * The files left out for the reason.
     *
     * @param  Collection<int, string>  $files
     * @param  string  $reason
     * @return PluginMissedFilesData
     */
    private function missedFilesOf(Collection $files, string $reason): PluginMissedFilesData
    {
        return PluginMissedFilesData::from([
            'reason' => Option::fromValue($reason)->map($this->words->reason(...)),
            'count' => $files->count(),
            'files' => $files->take(self::NAMED_FILES)->values()->all(),
        ]);
    }

    /**
     * The line of a rule that was not judged.
     */
    private function skippedOf(SkippedRule $skipped, RuleBook $book): PluginSkippedRuleData
    {
        return PluginSkippedRuleData::from([
            'rule' => $skipped->rule->map($book->nameOf(...)),
            'file' => $skipped->file,
            'reason' => $skipped->reason->map($this->words->reason(...)),
        ]);
    }
}
