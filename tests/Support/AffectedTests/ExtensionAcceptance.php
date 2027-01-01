<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use Symfony\Component\Process\Process;
use Tests\Everything\Calls\CommandList;
use Tests\Everything\Calls\EndpointList;
use Tests\Everything\Calls\ToolList;
use Tests\PageSwitches\PageTestCase;
use Tests\Support\Extensions\Unreached;
use Tests\Support\Extensions\WalkedExtension;
use Tests\Support\Extensions\WalkRun;
use Tests\Support\TimeLimits\Exceptions\TestTimedOut;

/**
 * Everything the journal checks of an extension, part by part: all parts run, and the end names each fault once.
 */
final class ExtensionAcceptance
{
    /**
     * The test files of the walk that each part runs, with what there has to be for them to run.
     */
    private const array WALKS = [
        'Pages' => ['pages' => ['ExtensionPageTest', 'ExtensionPageInEmptyJournalTest']],
        'Page switches and reloads' => [
            'screens' => ['ExtensionPageSwitchTest', 'ExtensionReloadTest', 'ExtensionValuePartsTest'],
        ],
        'Actions, changes and tools' => [
            'commands' => ['ExtensionActionTest', 'ExtensionActionInEmptyJournalTest'],
            'changes' => ['ExtensionChangeTest', 'ExtensionChangeInEmptyJournalTest'],
            'tools' => ['ExtensionToolTest', 'ExtensionToolInEmptyJournalTest'],
            'screens' => ['ExtensionActionReloadTest'],
        ],
        'Components and menus' => ['screens' => ['ExtensionOpeningTest']],
    ];

    /**
     * The journals a whole walk makes at most: a full one and an empty one.
     */
    private const int MOST_WORLDS = 2;

    /**
     * The most lines of a failure that the end shows.
     */
    private const int MOST_MESSAGE_LINES = 40;

    private string $worlds = '';

    private string $walkName = '';

    /**
     * Each fault, with the subjects it happened to.
     *
     * @var array<string, list<string>>
     */
    private array $faults = [];

    /**
     * A line for each test that ran out of time.
     *
     * @var list<string>
     */
    private array $ranOut = [];

    /**
     * @param  string  $root
     * @param  ExtensionPackage  $package
     * @param  ExtensionCheck  $check
     * @param  array<string, string|false>  $testEnvironment  the invoking shell's values, before Laravel loads .env
     */
    public function __construct(
        private readonly string $root,
        private readonly ExtensionPackage $package,
        private readonly ExtensionCheck $check,
        private readonly array $testEnvironment,
    ) {}

    /**
     * Runs every part, and gives a nonzero exit code when one failed.
     */
    public function run(): int
    {
        $unreached = tempnam(sys_get_temp_dir(), 'unreached');
        $this->worlds = tempnam(sys_get_temp_dir(), 'worlds');
        $this->walkName = bin2hex(random_bytes(8));
        $summary = [];

        $rules = array_map($this->check->step(...), ['Layout', 'Tables', 'PHP types', 'Architecture', 'Screen types']);

        $summary['Code rules and types'] = CheckOutcome::worstOf([CheckOutcome::Passed, ...$rules]);

        $found = $this->found();

        foreach (self::WALKS as $part => $groups) {
            $files = array_merge([], ...array_values(array_intersect_key($groups, array_filter($found))));

            fwrite(STDOUT, "\n== {$part}\n");

            $summary[$part] = $files === [] ? CheckOutcome::Skipped : $this->walk($part, $files, $unreached);
        }

        $screens = $this->check->step('Frontend tests');

        $walked = $summary['Components and menus'] ?? CheckOutcome::Skipped;
        $summary['Components and menus'] = CheckOutcome::worstOf([$walked, $screens]);
        $summary['The extension\'s own tests'] = $this->check->step('PHP tests');

        $made = count((array) file($this->worlds, FILE_IGNORE_NEW_LINES));

        fwrite(STDOUT, "\nJournals made: {$made}\n");

        // One full journal and one empty one for the whole walk: more means tests make their own again.
        $summary['Journals made once'] = CheckOutcome::of($made <= self::MOST_WORLDS);

        $this->report($summary, (array) file($unreached, FILE_IGNORE_NEW_LINES));
        $this->printWalked($found);
        $this->check->printJudged();

        unlink($unreached);
        unlink($this->worlds);

        if (array_all($summary, static fn (CheckOutcome $outcome): bool => $outcome->isGood())) {
            return 0;
        }

        return 1;
    }

    /**
     * How much the extension has of each thing that is walked.
     *
     * @return array<string, int>
     */
    private function found(): array
    {
        return [
            'pages' => iterator_count(EndpointList::reading()),
            'screens' => count(PageTestCase::walkedPages()),
            'commands' => iterator_count(CommandList::all()),
            'changes' => iterator_count(EndpointList::changing()),
            'tools' => iterator_count(ToolList::all()),
        ];
    }

    /**
     * Says how many classes of the extension the walk found, and says so when it found none.
     *
     * @param  array<string, int>  $found
     */
    private function printWalked(array $found): void
    {
        $classes = $found['screens'] + $found['commands'] + $found['tools'];

        if ($classes === 0) {
            fwrite(STDOUT, "Walked no class: found no page, command or tool under {$this->package->path}.\n");

            return;
        }

        $line = "Walked %d classes: %d pages, %d commands, %d tools.\n";

        fwrite(STDOUT, sprintf($line, $classes, $found['screens'], $found['commands'], $found['tools']));
    }

    /**
     * Runs the walks of a part and gathers what failed.
     *
     * @param  string  $part
     * @param  list<string>  $classes
     * @param  string  $unreached
     * @return CheckOutcome
     */
    private function walk(string $part, array $classes, string $unreached): CheckOutcome
    {
        $log = tempnam(sys_get_temp_dir(), 'walk');
        $events = tempnam(sys_get_temp_dir(), 'events');
        $files = array_map(static fn (string $class): string => "tests/Extension/{$class}.php", $classes);
        $configuration = $this->configurationOf($files);

        $process = new Process(
            [PHP_BINARY, 'vendor/bin/phpunit', '--no-results', '--log-junit', $log, '--log-events-text', $events, "--configuration={$configuration}"],
            $this->root,
            [
                ...$this->testEnvironment,
                'APP_ENV' => 'testing',
                WalkedExtension::PATH => $this->package->path,
                Unreached::FILE => $unreached,
                WalkRun::NAME => $this->walkName,
                WalkRun::WORLDS_FILE => $this->worlds,
            ],
        );

        $process->setTimeout(null);

        $process->run(static function (string $stream, string $output): void {
            fwrite($stream === Process::ERR ? STDERR : STDOUT, $output);
        });

        $faults = TestFaults::in($log);
        $this->ranOut = [...$this->ranOut, ...array_map(static fn (string $line): string => "{$line} · {$part}", $faults->ranOutLines())];

        $this->gather($part, $log);
        $this->gatherRisky($part, $events);

        unlink($log);
        unlink($events);
        unlink($configuration);

        if ($process->isSuccessful()) {
            return CheckOutcome::Passed;
        }

        return $faults->outcomeOfFailedRun();
    }

    /**
     * The journal's PHPUnit configuration with one suite of the files.
     *
     * @param  list<string>  $files
     * @return string
     */
    private function configurationOf(array $files): string
    {
        require_once "{$this->root}/tests/bin/test-runs.php";

        return configurationFor($this->root, $files);
    }

    /**
     * Keeps each failure of the log with its page, action or tool.
     */
    private function gather(string $part, string $log): void
    {
        $xml = simplexml_load_file($log, options: LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);

        foreach ($xml === false ? [] : ($xml->xpath('//testcase[error or failure]') ?: []) as $case) {
            $name = (string) $case['name'];
            $subject = preg_match('/with data set "(.*)"$/', $name, $found) === 1 ? $found[1] : $name;
            $journal = str_ends_with((string) $case['class'], 'InEmptyJournalTest') ? ' in an empty journal' : '';

            $report = (string) ($case->failure[0] ?? $case->error[0]);

            // One that ran out of time is named apart, with the part it was in.
            if (TestTimedOut::stageIn($report)->isDefined()) {
                continue;
            }

            foreach (self::faultsIn($report) as $fault) {
                $this->faults["{$part} · {$fault}"][] = $subject.$journal;
            }
        }
    }

    /**
     * Keeps why a test was judged risky, which fails its part and stands in no log of failures.
     */
    private function gatherRisky(string $part, string $events): void
    {
        preg_match_all('/^Test Considered Risky \((.+)\)\n(.+)$/m', (string) file_get_contents($events), $found, PREG_SET_ORDER);

        foreach ($found as [, $test, $reason]) {
            $this->faults["{$part} · {$reason}"][] = $test;
        }
    }

    /**
     * The faults a failure lists, or else its message without the frames.
     *
     * @param  string  $failure
     * @return list<string>
     */
    private static function faultsIn(string $failure): array
    {
        preg_match_all("/^\+\s+\d+ => '(.*)'$/m", $failure, $listed);

        if ($listed[1] !== []) {
            return $listed[1];
        }

        $lines = array_values(array_filter(
            explode("\n", $failure),
            static fn (string $line): bool => trim($line) !== '' && ! str_starts_with($line, '/'),
        ));

        $message = array_slice($lines, 1, self::MOST_MESSAGE_LINES);

        return [implode("\n", $message === [] ? [$lines[0] ?? 'failed'] : $message)];
    }

    /**
     * Prints how each part ended, each fault once, and what was not reached.
     *
     * @param  array<string, CheckOutcome>  $summary
     * @param  list<string>  $unreached
     */
    private function report(array $summary, array $unreached): void
    {
        fwrite(STDOUT, "\n");

        foreach ($this->faults as $fault => $subjects) {
            fwrite(STDOUT, "{$fault}\n      in ".implode(' | ', array_unique($subjects))."\n");
        }

        foreach (array_unique($unreached) as $line) {
            fwrite(STDOUT, "Not reached · {$line}\n");
        }

        foreach ($this->ranOut as $line) {
            fwrite(STDOUT, "{$line}\n");
        }

        $this->check->printRanOut();

        foreach ($summary as $part => $outcome) {
            $label = $outcome === CheckOutcome::Skipped ? 'Skipped, nothing to walk' : $outcome->value;

            fwrite(STDOUT, "{$part} · {$label}\n");
        }
    }
}
