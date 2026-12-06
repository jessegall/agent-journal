<?php

declare(strict_types=1);

namespace Tests\Support\Installation;

use Dotenv\Dotenv;
use Illuminate\Support\Facades\File;
use SplFileObject;
use Symfony\Component\Process\Process;

/**
 * An installation in a temporary folder whose Docker is a mock: the repository it follows is a real git
 * repository a test pushes to, the update script is the project's own, and the mock records every call a real
 * Docker would get and answers as a healthy one. Nothing here reaches a real Docker.
 */
final readonly class MockInstallation
{
    private const string BRANCH = 'version-6';

    public MockDocker $docker;

    private function __construct(private string $folder)
    {
        $this->docker = new MockDocker("{$folder}/mock");
    }

    /**
     * A contained installation that has installed nothing yet, following a repository with the project's own Docker
     * scripts in its first commit.
     */
    public static function contained(): self
    {
        $token = getenv('TEST_TOKEN') ?: 'alone';
        $installation = new self(sys_get_temp_dir()."/installation-{$token}-".bin2hex(random_bytes(6)));

        foreach (['repository', 'installation/images', 'installation/secrets', 'state', 'mock'] as $piece) {
            File::makeDirectory("{$installation->folder}/{$piece}", 0o755, true);
        }

        File::copyDirectory(__DIR__.'/repository', $installation->repository());
        File::copyDirectory(base_path('.docker/agent'), $installation->repository().'/.docker/agent');
        File::copyDirectory(base_path('.docker/drivers'), $installation->repository().'/.docker/drivers');
        File::copyDirectory(base_path('.docker/updater'), $installation->repository().'/.docker/updater');
        File::copyDirectory(base_path('scripts/lib'), $installation->repository().'/scripts/lib');
        File::copy(__DIR__.'/installation.env', $installation->root().'/.env');
        File::copy(base_path('.docker/updater/loop.sh'), "{$installation->folder}/state/journal-updater");
        File::put("{$installation->folder}/state/release.key", 'mock');
        $installation->git('init', '--quiet', '--initial-branch', self::BRANCH);
        $installation->commit();

        return $installation;
    }

    /**
     * Commits the files, each a path in the repository and its content, as the branch's newest commit.
     *
     * @param  array<string, string>  $files
     */
    public function push(array $files, string $subject = 'push'): string
    {
        foreach ($files as $path => $content) {
            File::ensureDirectoryExists(dirname("{$this->repository()}/{$path}"));
            File::put("{$this->repository()}/{$path}", $content);
        }

        return $this->commit($subject);
    }

    /**
     * Commits the removal of the files, each a path in the repository, as the branch's newest commit.
     *
     * @param  list<string>  $paths
     */
    public function pushRemoval(array $paths): string
    {
        File::delete(array_map(fn (string $path) => "{$this->repository()}/{$path}", $paths));

        return $this->commit();
    }

    /**
     * Deletes one file of the installation folder, as a checkout that never installed a commit lacks it.
     */
    public function deleteFile(string $path): void
    {
        File::delete("{$this->root()}/{$path}");
    }

    /**
     * Writes a file into the installation folder, as a build or the app writes one that no commit holds.
     */
    public function writeFile(string $path, string $content): void
    {
        File::ensureDirectoryExists(dirname("{$this->root()}/{$path}"));
        File::put("{$this->root()}/{$path}", $content);
    }

    /**
     * The updater's last update as it wrote it for the update bar.
     *
     * @return array<string, string>
     */
    public function updateState(): array
    {
        return File::json("{$this->root()}/storage/installation/update.json");
    }

    /**
     * Gives the installation's .env the setting, as an install or its owner would.
     */
    public function useSetting(string $name, string $value): void
    {
        File::append("{$this->root()}/.env", "{$name}={$value}\n");
    }

    /**
     * Whether the installation folder holds the file, a path relative to it.
     */
    public function holdsFile(string $path): bool
    {
        return File::exists("{$this->root()}/{$path}");
    }

    /**
     * Runs the project's update script once, as the updater's loop does every minute.
     */
    public function update(): Process
    {
        return $this->run('update.sh');
    }

    public function supervisor(): MockHostSupervisor
    {
        $home = (string) realpath((string) getenv('HOME'));
        $scratch = $home.'/.journal-supervisor-'.basename($this->folder);

        return new MockHostSupervisor($this->docker, $scratch);
    }

    public function updateDuringContainerStart(): Process
    {
        $lock = new SplFileObject("{$this->root()}/project-exports/start.lock", 'c');
        $lock->flock(LOCK_SH);

        try {
            return $this->update();
        } finally {
            $lock->flock(LOCK_UN);
        }
    }

    /**
     * Runs one round of the updater's loop: the mock sleep ends it where it would wait a minute.
     */
    public function runLoopOnce(): Process
    {
        return $this->run('loop.sh');
    }

    /**
     * Runs the updater's factory reset step once, as the updater's loop does before each round.
     */
    public function factoryReset(): Process
    {
        return $this->run('factory-reset.sh');
    }

    /**
     * Runs the supervisor's repair step once, as the updater's loop does after each round, with no pause between tries.
     */
    public function repair(): Process
    {
        return $this->run('repair.sh', ['JOURNAL_REPAIR_PAUSE_SECONDS' => '0']);
    }

    /**
     * Makes Docker list the installation's containers as given: each a service, its state, health and exit code.
     *
     * @param  list<array{Service: string, State: string, Health: string, ExitCode: int}>  $containers
     */
    public function containersAre(array $containers): void
    {
        File::put("{$this->folder}/mock/containers.json", json_encode($containers, JSON_THROW_ON_ERROR));
    }

    /**
     * Makes every step the supervisor runs again end with the exit code.
     */
    public function endStepsWith(int $code): void
    {
        File::put("{$this->folder}/mock/step-exit", (string) $code);
    }

    /**
     * Makes Docker print the container list as the text given, such as a malformed or cut-off probe.
     */
    public function containerListIs(string $text): void
    {
        File::put("{$this->folder}/mock/containers.json", $text);
    }

    /**
     * The supervisor's last published snapshot, storage/installation/faults.json, as written; empty before the first.
     */
    public function faultsSnapshot(): string
    {
        return $this->recorded('storage/installation/faults.json');
    }

    /**
     * The services of the last published snapshot by name; none before the first.
     *
     * @return array<string, array<string, mixed>>
     */
    public function faults(): array
    {
        $snapshot = $this->faultsSnapshot();

        if ($snapshot === '') {
            return [];
        }

        $services = json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR)['services'];

        return array_column($services, null, 'name');
    }

    /**
     * Whether a download was asked for whose address holds the part.
     */
    public function wasFetched(string $piece): bool
    {
        $log = "{$this->folder}/mock/requests.log";

        return File::exists($log) && str_contains(File::get($log), $piece);
    }

    /**
     * @param  array<string, string>  $environment
     */
    private function run(string $script, array $environment = []): Process
    {
        $update = new Process(['sh', base_path(".docker/updater/{$script}")], $this->root(), [
            'JOURNAL_ROOT' => $this->root(),
            'JOURNAL_BRANCH' => self::BRANCH,
            'JOURNAL_REPOSITORY' => $this->repository(),
            'JOURNAL_UPDATER_STATE' => "{$this->folder}/state",
            'JOURNAL_UPDATER_LOOP' => "{$this->folder}/state/journal-updater",
            ...$this->docker->environment(),
            ...$environment,
        ]);
        $update->run();

        return $update;
    }

    /**
     * The value .env gives the setting.
     */
    public function setting(string $name): string
    {
        return Dotenv::parse(File::get($this->root().'/.env'))[$name] ?? '';
    }

    /**
     * The value the credential service's own settings file gives the setting.
     */
    public function credentialsSetting(string $name): string
    {
        $path = $this->root().'/.credentials.env';

        return File::exists($path) ? (Dotenv::parse(File::get($path))[$name] ?? '') : '';
    }

    /**
     * The permission bits of a file of the installation, such as 0600.
     */
    public function modeOf(string $path): int
    {
        return fileperms("{$this->root()}/{$path}") & 0777;
    }

    /**
     * The version file the app services mount: the commit, its branch and its tag, one per line.
     */
    public function installedVersion(): string
    {
        return $this->recorded('storage/installation/installed-version');
    }

    public function installedCommit(): string
    {
        return $this->recorded('.installed-commit');
    }

    public function failedCommit(): string
    {
        return $this->recorded('.failed-commit');
    }

    public function remove(): void
    {
        File::deleteDirectory($this->folder);
    }

    private function recorded(string $file): string
    {
        $path = "{$this->root()}/{$file}";

        return File::exists($path) ? trim(File::get($path)) : '';
    }

    public function failMigrationDiff(): void
    {
        File::put("{$this->folder}/mock/migration-diff-fails", '');
    }

    private function commit(string $subject = 'push'): string
    {
        $this->git('add', '--all');
        $this->git('commit', '--quiet', '--message', $subject);

        return trim($this->git('rev-parse', 'HEAD'));
    }

    private function git(string ...$arguments): string
    {
        $identity = ['-c', 'user.name=Test', '-c', 'user.email=test@journal.test'];
        $git = new Process(['git', ...$identity, ...$arguments], $this->repository(), [
            'GIT_DIR' => false,
            'GIT_WORK_TREE' => false,
        ]);
        $git->mustRun();

        return $git->getOutput();
    }

    private function repository(): string
    {
        return "{$this->folder}/repository";
    }

    private function root(): string
    {
        return "{$this->folder}/installation";
    }
}
