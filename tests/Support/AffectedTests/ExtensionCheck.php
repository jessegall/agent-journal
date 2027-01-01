<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use App\Engine\Extensions\Reading\ScreenshotSorter;
use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Support\ExtensionChanges\ChangedDoorNotes;
use Tests\Support\Extensions\ExtensionMigrations;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Runs the development checks against only the selected extension files.
 */
final class ExtensionCheck
{
    /**
     * The checks, in the order they run.
     */
    private const array STEPS = [
        'Layout',
        'Screenshots',
        'Tables',
        'PHP types',
        'Architecture',
        'Screen types',
        'Frontend tests',
        'PHP tests',
    ];

    /**
     * @var array<string, int>
     */
    private array $ruleCounts = [];

    private int|null $judgedFiles = null;

    private int $programs = 0;

    /**
     * The failed tests of the checks that ran PHPUnit.
     */
    private TestFaults $faults;

    /**
     * @param  string  $root
     * @param  ExtensionPackage  $package
     * @param  list<string>  $files
     * @param  ExtensionGenerator  $generator
     * @param  array<string, string|false>  $testEnvironment  the invoking shell's values, before Laravel loads .env
     * @param  list<string>  $rules  the short names of the architecture rules to apply, every rule when empty
     */
    public function __construct(
        private readonly string $root,
        private readonly ExtensionPackage $package,
        private readonly array $files,
        private readonly ExtensionGenerator $generator,
        private readonly array $testEnvironment,
        private readonly array $rules,
    ) {
        $this->faults = TestFaults::none();
    }

    /**
     * How many programs its checks started, Git beside them.
     */
    public function startedPrograms(): int
    {
        return $this->programs;
    }

    /**
     * Runs the tests the filters name in these files, and fails a run that ended before all of them ran.
     *
     * @param  list<string>  $files
     * @param  array<string, int>  $countsByFilter  how many tests each name filter selects
     * @return CheckOutcome
     */
    public function pickedPhpTests(array $files, array $countsByFilter): CheckOutcome
    {
        fwrite(STDOUT, "\n== PHP tests\n");

        $outcomes = [];

        foreach ($countsByFilter as $filter => $count) {
            $outcomes[] = $this->phpunit($files, options: ["--filter={$filter}"], expected: $count);
        }

        return CheckOutcome::worstOf($outcomes);
    }

    /**
     * Runs these files of screen tests, with the screens the extension replaces in the place of the journal's.
     *
     * @param  list<string>  $files
     * @return CheckOutcome
     */
    public function pickedFrontendTests(array $files): CheckOutcome
    {
        fwrite(STDOUT, "\n== Frontend tests\n");

        return CheckOutcome::of($this->screenTests($files));
    }

    /**
     * Streams each check and reports its result, with a nonzero exit code for a failed check.
     */
    public function run(): int
    {
        $summary = [];

        foreach (self::STEPS as $name) {
            $summary[$name] = $this->step($name);
        }

        fwrite(STDOUT, "\n");

        $this->printRanOut();

        foreach ($summary as $name => $outcome) {
            fwrite(STDOUT, "{$name} · {$outcome->value}\n");
        }

        foreach ($this->ruleCounts as $rule => $count) {
            fwrite(STDOUT, "{$rule} · {$count}\n");
        }

        $this->printJudged();

        foreach (ChangedDoorNotes::of($this->root, $this->files) as $note) {
            fwrite(STDOUT, "{$note}\n");
        }

        if (array_all($summary, static fn (CheckOutcome $outcome): bool => $outcome->isGood())) {
            return 0;
        }

        return 1;
    }

    /**
     * Names each test that ran out of time, with the part it was in.
     */
    public function printRanOut(): void
    {
        foreach ($this->faults->ranOutLines() as $line) {
            fwrite(STDOUT, "{$line}\n");
        }
    }

    /**
     * Says how many files of the extension the architecture rules judged, once they ran.
     */
    public function printJudged(): void
    {
        if ($this->judgedFiles !== null) {
            fwrite(STDOUT, sprintf("Judged %d extension files.\n", $this->judgedFiles));
        }
    }

    /**
     * Streams the check with the name and gives how it ended; skipped for one with nothing to check.
     */
    public function step(string $name): CheckOutcome
    {
        fwrite(STDOUT, "\n== {$name}\n");

        try {
            $result = match ($name) {
                'Layout' => $this->layout(),
                'Screenshots' => $this->screenshots(),
                'Tables' => $this->tables(),
                'PHP types' => $this->phpTypes(),
                'Architecture' => $this->architecture(),
                'Screen types' => $this->screenTypes(),
                'Frontend tests' => $this->frontendTests(),
                'PHP tests' => $this->phpTests(),
            };
        } catch (RuntimeException $error) {
            fwrite(STDERR, $error->getMessage()."\n");

            return CheckOutcome::Failed;
        }

        if ($result instanceof CheckOutcome) {
            return $result;
        }

        return CheckOutcome::of($result);
    }

    /**
     * Whether the file lies in one of the folders.
     *
     * @param  string  $file
     * @param  list<string>  $folders
     * @return bool
     */
    private static function liesIn(string $file, array $folders): bool
    {
        return array_any($folders, static fn (string $folder): bool => str_starts_with($file, "{$folder}/"));
    }

    /**
     * Checks PHP layout using the journal's Pint profile.
     */
    private function layout(): bool|null
    {
        $php = array_filter($this->files, str_ends_with(?, '.php'));
        $files = array_values(array_filter($php, DomainFileReader::isHandWrittenPhp(...)));

        return $this->onFiles(['vendor/bin/pint', '--test', '--format', 'agent'], $files);
    }

    /**
     * Names each file of screenshots/ the journal would leave out; none for a package without the folder.
     */
    private function screenshots(): bool|null
    {
        $folder = $this->package->path.'/'.ScreenshotSorter::FOLDER;

        if (! is_dir($folder)) {
            return null;
        }

        $files = [];

        foreach (new Filesystem()->allFiles($folder) as $file) {
            $files[ScreenshotSorter::FOLDER.$file->getRelativePathname()] = $file->getContents();
        }

        $wrong = new ScreenshotSorter()->sort($files)->wrong;

        foreach ($wrong as $name => $reason) {
            fwrite(STDOUT, ScreenshotSorter::FOLDER."{$name} is left out: {$reason}.\n");
        }

        return $wrong === [];
    }

    /**
     * Runs every migration of the extension on the test database and names each change the install's trial refuses;
     * none for a package without migrations.
     */
    private function tables(): CheckOutcome|null
    {
        if (ExtensionMigrations::of($this->package) === []) {
            return null;
        }

        // Without the installed extensions, so the database holds none of their tables before the migrations run.
        return $this->phpunit(['tests/Extension/ExtensionTablesTest.php'], ['JOURNAL_EXTENSIONS_OFF' => 'all']);
    }

    /**
     * Checks the extension's PHP source with the journal's PHPStan configuration.
     */
    private function phpTypes(): bool|null
    {
        $sources = array_values($this->package->sourceFolders());

        $files = array_filter(
            $this->files,
            static fn (string $file): bool => self::liesIn($file, $sources) && str_ends_with($file, '.php'),
        );

        if ($files === []) {
            return null;
        }

        $config = $this->temporaryFile('phpstan', 'neon');

        try {
            $included = json_encode($this->root.'/phpstan.neon', JSON_THROW_ON_ERROR);
            $bootstrap = json_encode($this->root.'/tests/bin/extension-autoload.php', JSON_THROW_ON_ERROR);

            $override = <<<NEON
                includes:
                    - {$included}
                parameters:
                    excludePaths!:
                        analyse: []
                        analyseAndScan: []
                    reportUnmatchedIgnoredErrors: false
                    bootstrapFiles:
                        - {$bootstrap}
                NEON;

            file_put_contents($config, $override);

            $command = ['vendor/bin/phpstan', 'analyse', '--memory-limit=2G', '--configuration='.$config];

            return $this->process([...$command, ...$files]);
        } finally {
            unlink($config);
        }
    }

    /**
     * Applies the journal's rules and reports how many extension files they judged.
     */
    private function architecture(): bool
    {
        $declarations = array_merge([], ...array_map(
            static fn (string $folder): array => glob("{$folder}/*Domain.php") ?: [],
            array_values($this->package->sourceFolders()),
        ));

        $result = CodeValidatorRegistry::extensionFindings(
            $this->package->path,
            $this->package->namespace,
            $this->files,
            $declarations,
            $this->package->retainedModels,
            $this->package->ownedWords,
            only: array_map(CodeValidatorRegistry::validatorNamed(...), $this->rules),
            onBatch: self::printCollected(...),
        );

        $this->judgedFiles = $result['files'];

        foreach ($result['excluded'] as $rule => $reason) {
            fwrite(STDOUT, class_basename($rule).' · '.$reason."\n");
        }

        foreach ($result['findings'] as $rule => $findings) {
            $name = class_basename($rule);

            $this->ruleCounts[$name] = count($findings);

            $message = CodeValidatorRegistry::messageForExtension($rule);

            fwrite(STDOUT, "{$name} · {$message}\n");

            foreach ($findings as $finding) {
                $line = is_string($finding) ? $finding : ($finding['text'] ?? json_encode($finding, JSON_UNESCAPED_SLASHES));

                fwrite(STDOUT, "  {$line}\n");
            }
        }

        return $result['findings'] === [];
    }

    /**
     * Shows how many of the journal's own files the rules have read, as the first run reads all of them.
     */
    private static function printCollected(int $walked, int $total): void
    {
        fwrite(STDOUT, "Journal facts · {$walked}/{$total} files\n");
    }

    /**
     * Checks the types of the selected Vue and TypeScript files and their imports.
     */
    private function screenTypes(): bool|null
    {
        $files = array_values(array_filter($this->files, self::isScreenFile(...)));

        if ($files === []) {
            return null;
        }

        if (! $this->generator->hasScreenTypes() && $this->generator->writeScreenTypes() !== 0) {
            return false;
        }

        $config = $this->temporaryFile('tsconfig', 'json');

        try {
            $types = $this->root.'/resources/js/**/*.d.ts';

            $content = json_encode([
                'extends' => $this->root.'/tsconfig.json',
                'files' => $files,
                'include' => [$types],
                'exclude' => [],
            ], JSON_THROW_ON_ERROR);

            file_put_contents($config, $content);

            return $this->typedScreens($config);
        } finally {
            unlink($config);
        }
    }

    /**
     * Checks the screens and fails only for errors in the package's files; those in the journal's are counted apart.
     */
    private function typedScreens(string $config): bool
    {
        $compiler = ['node', 'node_modules/vue-tsc/bin/vue-tsc.js', '--noEmit', '--pretty', 'false', '--project'];
        $process = new Process([...$compiler, $config], $this->root);
        $this->programs++;

        $process->setTimeout(null);

        $process->run();

        $errors = ScreenTypeErrors::in($process->getOutput(), $this->root, $this->package->path);

        fwrite(STDOUT, $errors->ofPackage);
        fwrite(STDERR, $process->getErrorOutput());

        if ($errors->elsewhere > 0) {
            fwrite(STDOUT, "{$errors->elsewhere} errors lie in the journal's own files. Run composer generated to renew its types.\n");
        }

        return $process->isSuccessful() || ($errors->ofPackage === '' && $errors->elsewhere > 0);
    }

    /**
     * Runs the selected frontend tests using the journal's Vue test configuration.
     */
    private function frontendTests(): bool|null
    {
        $files = array_values(array_filter($this->files, str_ends_with(?, '.test.ts')));

        if ($files === []) {
            return null;
        }

        return $this->screenTests($files);
    }

    /**
     * @param  list<string>  $files
     * @return bool
     */
    private function screenTests(array $files): bool
    {
        $include = json_encode($files, JSON_THROW_ON_ERROR);

        return $this->process(['sh', 'tests/bin/extension-frontend.sh'], [
            'JOURNAL_EXTENSION_TEST_FILES' => $include,
            'JOURNAL_REPLACEMENTS_FROM' => $this->package->path,
            'WAYFINDER_GENERATED' => '1',
        ]);
    }

    /**
     * Runs only the extension's selected PHPUnit files.
     */
    private function phpTests(): CheckOutcome|null
    {
        $folders = array_values($this->package->testFolders());

        $files = array_filter(
            $this->files,
            static fn (string $file): bool => self::liesIn($file, $folders) && str_ends_with($file, 'Test.php'),
        );

        if ($files === []) {
            return null;
        }

        return $this->phpunit(array_values($files));
    }

    /**
     * Runs the PHPUnit files with the extension's classes loadable and shows what failed.
     *
     * @param  list<string>  $files
     * @param  array<string, string>  $environment  what the run has besides the invoking shell's values
     * @param  list<string>  $options
     * @param  int  $expected  how many tests have to run, 0 when that is not known
     * @return CheckOutcome
     */
    private function phpunit(array $files, array $environment = [], array $options = [], int $expected = 0): CheckOutcome
    {
        $key = config('app.key');

        if (! is_string($key) || $key === '') {
            throw new RuntimeException('The test app needs an APP_KEY. Run php artisan key:generate in the development copy.');
        }

        $log = $this->temporaryFile('junit', 'xml');

        try {
            $bootstrap = 'auto_prepend_file='.$this->root.'/tests/bin/extension-autoload.php';
            $command = [PHP_BINARY, '-d', $bootstrap, 'vendor/bin/phpunit', '--no-results', '--log-junit', $log];
            $passed = $this->process([...$command, ...$options, ...$files], [...$this->testEnvironment, ...$environment]);
            $ran = RanTests::countIn($log);

            if ($ran < $expected) {
                fwrite(STDERR, "\nThe tests ended early: {$ran} of {$expected} are reported.\n");

                $passed = false;
            }

            if ($passed) {
                return CheckOutcome::Passed;
            }

            $this->printTestFailures($log);

            $faults = TestFaults::in($log);
            $this->faults = $this->faults->and($faults);

            return $faults->outcomeOfFailedRun();
        } finally {
            unlink($log);
        }
    }

    /**
     * Shows the failure message and the relevant frames without the dependencies' frames.
     */
    private function printTestFailures(string $log): void
    {
        $xml = simplexml_load_file($log, options: LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);

        if ($xml === false) {
            return;
        }

        $failures = $xml->xpath('//testcase/error | //testcase/failure') ?: [];

        foreach ($failures as $failure) {
            $lines = explode("\n", trim((string) $failure));
            $relevant = array_values(array_filter($lines, static fn (string $line): bool => ! str_contains($line, '/vendor/')));

            fwrite(STDOUT, implode("\n", array_slice($relevant, 0, 14))."\n");
        }
    }

    /**
     * A temporary file beside the journal dependencies so the type tools can resolve their modules.
     */
    private function temporaryFile(string $kind, string $suffix): string
    {
        $file = tempnam($this->root.'/storage/framework', "extension-{$kind}-");

        if ($file === false) {
            throw new RuntimeException("Could not write the extension {$kind} file.");
        }

        $named = "{$file}.{$suffix}";

        if (! rename($file, $named)) {
            unlink($file);

            throw new RuntimeException("Could not name the extension {$kind} file.");
        }

        return $named;
    }

    /**
     * Runs a check only when there are selected files it can read.
     *
     * @param  list<string>  $command
     * @param  list<string>  $files
     * @return bool|null
     */
    private function onFiles(array $command, array $files): bool|null
    {
        if ($files === []) {
            return null;
        }

        return $this->process([...$command, ...$files]);
    }

    /**
     * Streams output and gives whether the check succeeded.
     *
     * @param  list<string>  $command
     * @param  array<string, string|false>  $environment
     * @return bool
     */
    private function process(array $command, array $environment = []): bool
    {
        $process = new Process($command, $this->root, [
            ...$environment,
            'APP_ENV' => 'testing',
            ...$this->package->environment(),
        ]);

        $process->setTimeout(null);
        $this->programs++;

        $process->run(static function (string $stream, string $output): void {
            fwrite($stream === Process::ERR ? STDERR : STDOUT, $output);
        });

        return $process->isSuccessful();
    }

    /**
     * A file used by the package's Vue or TypeScript code.
     */
    private static function isScreenFile(string $path): bool
    {
        return str_ends_with($path, '.vue') || str_ends_with($path, '.ts');
    }
}
