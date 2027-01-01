<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The quick check of an extension: the tests nearest its change and the code rules on its changed files alone.
 */
final readonly class ExtensionAffected
{
    /**
     * The folder of an extension that holds the screens it replaces, each at the path of the journal's own.
     */
    private const string REPLACEMENTS = 'replaces/';

    /**
     * @param  string  $root
     * @param  ExtensionPackage  $package
     * @param  Option<string>  $since  the commit of the extension's Git the changes are taken from, the last one without
     */
    public function __construct(private string $root, private ExtensionPackage $package, private Option $since) {}

    /**
     * Runs the check and gives a nonzero exit code when a part failed or did too much work.
     *
     * @param  callable(list<string>): ExtensionCheck  $checkOf  the check of the files it is given
     * @return int
     */
    public function run(callable $checkOf): int
    {
        $reading = CodeReading::begin(CodeScan::installed(), new Some($this->package->path));
        $changes = $this->package->changesSince($this->since->getOrElse('HEAD'));

        if ($changes === []) {
            $from = $this->since->getOrElse('its last commit');

            fwrite(STDOUT, "Nothing changed in {$this->package->name} since {$from}, so no test runs.\n");

            return 0;
        }

        $picker = new AffectedTestPicker($this->package->path, CodeLayout::ofExtension());
        $selection = $picker->for($changes);
        $listed = ListedTests::nearestOf($selection, AffectedTestPicker::MOST_TEST_METHODS);
        $journal = $this->journalScreenTestsOf($changes, AffectedTestPicker::MOST_TEST_METHODS - $listed->count);
        $work = $reading->end(0);

        $this->printSelection($changes, $selection, $listed, $journal);

        $check = $checkOf($this->package->existing($changes));
        $summary = $this->testOutcomes($check, $selection, $listed, $journal);
        $summary += $this->ruleOutcomes($check, $changes);

        return $this->report($check, $summary, $work->withPrograms($check->startedPrograms()));
    }

    /**
     * The journal's tests of the screens a changed file replaces, nearest first; none without such a change.
     *
     * @param  list<string>  $changes
     * @param  int  $mostTests
     * @return ListedTests
     */
    private function journalScreenTestsOf(array $changes, int $mostTests): ListedTests
    {
        $replaced = [];

        foreach ($changes as $change) {
            if (! str_starts_with($change, self::REPLACEMENTS)) {
                continue;
            }

            $original = substr($change, strlen(self::REPLACEMENTS));

            if (! is_file("{$this->root}/{$original}")) {
                fwrite(STDOUT, "{$change} replaces a file the journal does not have.\n");
            }

            $replaced[] = $original;
        }

        $selection = $replaced === [] ? AffectedTestSelection::nearestOf([], 0, 0) : new AffectedTestPicker($this->root)->for($replaced);

        return ListedTests::nearestOf($selection, $mostTests);
    }

    /**
     * Says which tests run and how the change reaches them.
     *
     * @param  list<string>  $changes
     */
    private function printSelection(array $changes, AffectedTestSelection $selection, ListedTests $listed, ListedTests $journal): void
    {
        $count = $listed->count + $journal->count;
        $changed = count($changes);

        fwrite(STDOUT, "Changed files in {$this->package->name}: {$changed}.\n");

        if ($count === 0) {
            fwrite(STDOUT, "No test reaches the changed files.\n");

            return;
        }

        fwrite(STDOUT, sprintf(
            "Tests nearest the change: %d, reached %d rings out; reached tests left out: %d.\n",
            $count,
            $selection->farthestStep,
            $listed->leftOut + $selection->leftOut + $journal->leftOut,
        ));

        foreach ($selection->trailToTests() as $step) {
            $via = $step->via === [] ? '' : ' via '.implode(', ', $step->via);

            fwrite(STDOUT, "  ring {$step->step}: {$step->file}{$via}\n");
        }

        foreach ($journal->frontendFiles as $file) {
            fwrite(STDOUT, "  journal's screen test: {$file}\n");
        }
    }

    /**
     * Runs the picked tests, those of PHP and those of the screens.
     *
     * @return array<string, CheckOutcome>
     */
    private function testOutcomes(ExtensionCheck $check, AffectedTestSelection $selection, ListedTests $listed, ListedTests $journal): array
    {
        $summary = [];

        if ($listed->patterns !== []) {
            $files = array_map(fn (string $file): string => "{$this->package->path}/{$file}", $selection->phpFiles());

            $summary['PHP tests'] = $check->pickedPhpTests($files, $listed->countsByFilter());
        }

        $screens = [
            ...array_map(fn (string $file): string => "{$this->package->path}/{$file}", $listed->frontendFiles),
            ...array_map(fn (string $file): string => "{$this->root}/{$file}", $journal->frontendFiles),
        ];

        if ($screens !== []) {
            $summary['Frontend tests'] = $check->pickedFrontendTests($screens);
        }

        return $summary;
    }

    /**
     * Runs the code rules on the changed files that still stand.
     *
     * @param  ExtensionCheck  $check
     * @param  list<string>  $changes
     * @return array<string, CheckOutcome>
     */
    private function ruleOutcomes(ExtensionCheck $check, array $changes): array
    {
        if ($this->package->existing($changes) === []) {
            fwrite(STDOUT, "\nEvery changed file is gone, so no code rule has anything to judge.\n");

            return [];
        }

        $steps = [
            'Layout' => true,
            'Screenshots' => preg_grep('~^screenshots/~', $changes) !== [],
            'Tables' => preg_grep('~(^|/)database/migrations/~', $changes) !== [],
            'PHP types' => true,
            'Architecture' => true,
            'Screen types' => true,
        ];

        $summary = [];

        foreach (array_keys(array_filter($steps)) as $step) {
            $summary[$step] = $check->step($step);
        }

        return $summary;
    }

    /**
     * Prints how each part ended and what the check did.
     *
     * @param  ExtensionCheck  $check
     * @param  array<string, CheckOutcome>  $summary
     * @param  CheckWork  $work
     * @return int
     */
    private function report(ExtensionCheck $check, array $summary, CheckWork $work): int
    {
        fwrite(STDOUT, "\n");

        $check->printRanOut();

        foreach ($summary as $part => $outcome) {
            fwrite(STDOUT, "{$part} · {$outcome->value}\n");
        }

        $check->printJudged();

        fwrite(STDOUT, "{$work->line()}\n");

        foreach ($work->faults() as $fault) {
            fwrite(STDERR, "The check does too much work: {$fault}. Find what causes it; never raise the limit for it.\n");
        }

        $isGood = $work->faults() === [] && array_all($summary, static fn (CheckOutcome $outcome): bool => $outcome->isGood());

        return $isGood ? 0 : 1;
    }
}
