<?php

declare(strict_types=1);

namespace Tests\Unit\Tools;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\TestCase;

/**
 * The names check on the command line, tools/refactoring/name-faults.php, and the one rename tool,
 * tools/refactoring/rename.php: a staged scan judges only the files staged for a commit, and one rename run lists every
 * PHP and frontend name the pairs of its map change.
 */
#[TimeLimit(seconds: 60, reason: 'It runs the names tool as a program, which reads the words the whole scan learned.')]
final class NameFaultsToolTest extends TestCase
{
    private const string STAGED_NAME = 'class StepToRun';

    private const string FIXTURE = 'tests/Fixtures/Architecture/Names';

    private const string NAMES_TOOL = 'tools/refactoring/name-faults.php';

    private const string RENAME_TOOL = 'tools/refactoring/rename.php';

    public function test_a_staged_scan_judges_only_the_staged_files(): void
    {
        $staged = 'tests/Fixtures/StagedNames/StepToRun.php';
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory(base_path(dirname($staged))));
        File::ensureDirectoryExists(base_path(dirname($staged)));
        File::put(base_path($staged), "<?php\n\nnamespace Tests\\Fixtures\\StagedNames;\n\nfinal class StepToRun {}\n");

        $scan = $this->scan(['--staged'], environment: ['GIT_INDEX_FILE' => $this->indexStaging($staged)]);

        $this->assertSame(1, $scan->getExitCode(), $scan->getOutput().$scan->getErrorOutput());
        $this->assertStringContainsString(self::STAGED_NAME, $scan->getOutput());
        $this->assertStringNotContainsString('PartToSpawn', $scan->getOutput());
    }

    public function test_one_rename_run_applies_every_pair_of_its_map_to_php_and_frontend_names(): void
    {
        $scan = $this->runTool(self::RENAME_TOOL, ['--map=ledger:account,runner:worker', '--path='.self::FIXTURE]);

        $this->assertSame(0, $scan->getExitCode(), $scan->getOutput().$scan->getErrorOutput());
        $renames = $this->renamePairsIn($scan->getOutput());
        $this->assertContains(['LedgerRunner', 'AccountWorker'], $renames);
        $this->assertContains(['ledgerToCheck', 'accountToCheck'], $renames);
    }

    public function test_a_staged_fixture_of_faults_kept_on_purpose_still_commits(): void
    {
        $scan = $this->scan(['--staged'], environment: ['GIT_INDEX_FILE' => $this->indexStaging(self::FIXTURE.'/PartToSpawn.php')]);

        $this->assertSame(0, $scan->getExitCode(), $scan->getOutput().$scan->getErrorOutput());
    }

    public function test_a_staged_scan_with_nothing_staged_passes(): void
    {
        $scan = $this->scan(['--staged'], environment: ['GIT_INDEX_FILE' => $this->indexStaging()]);

        $this->assertSame(0, $scan->getExitCode(), $scan->getOutput().$scan->getErrorOutput());
    }

    /**
     * An index of its own, holding HEAD with each file given staged as changed, so the project's own index is untouched.
     */
    private function indexStaging(string ...$files): string
    {
        $index = tempnam(sys_get_temp_dir(), 'names-index');
        $git = fn (string ...$arguments) => new Process(['git', ...$arguments], base_path(), ['GIT_INDEX_FILE' => $index])->mustRun();
        $git('read-tree', 'HEAD');

        foreach ($files as $file) {
            $changed = trim(new Process(['git', 'hash-object', '-w', '--stdin'], base_path())->setInput("<?php\n")->mustRun()->getOutput());
            $git('update-index', '--add', '--cacheinfo', "100644,{$changed},{$file}");
        }

        return $index;
    }

    /**
     * @param  list<string>  $arguments
     * @param  array<string, string>  $environment
     */
    private function scan(array $arguments = [], array $environment = []): Process
    {
        return $this->runTool(self::NAMES_TOOL, $arguments, $environment);
    }

    /**
     * @param  list<string>  $arguments
     * @param  array<string, string>  $environment
     */
    private function runTool(string $tool, array $arguments, array $environment = []): Process
    {
        $process = new Process([PHP_BINARY, $tool, ...$arguments], base_path(), $environment, timeout: 300);
        $process->run();

        return $process;
    }

    /**
     * Each line of a rename listing that names an old and a new name, as the pair of them.
     *
     * @return list<list<string>>
     */
    private function renamePairsIn(string $listing): array
    {
        $lines = array_filter(array_map(trim(...), explode("\n", $listing)));

        return array_values(array_map($this->renamePairOf(...), $lines));
    }

    /**
     * The old name, without its namespace, and the new name a listing line ends with.
     *
     * @return list<string>
     */
    private function renamePairOf(string $line): array
    {
        $words = explode(' ', $line);
        $oldName = array_slice(explode('\\', $words[count($words) - 2]), -1)[0];

        return [$oldName, end($words)];
    }
}
