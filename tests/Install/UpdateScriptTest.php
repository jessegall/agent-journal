<?php

declare(strict_types=1);

namespace Tests\Install;

use App\Engine\Testing\RecordedDocker;
use App\Engine\Testing\ShellRun;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/**
 * update.sh, run for real as a shell script in an installation that install.sh made, against a docker that answers
 * from recordings, with the branch's tarball served from a local repository folder.
 */
final class UpdateScriptTest extends TestCase
{
    private RecordedDocker|null $docker = null;

    private ReleaseRepository|null $repository = null;

    private string $installedCommit = '';

    protected function tearDown(): void
    {
        $this->docker?->stop();
        parent::tearDown();
    }

    public function test_nothing_is_built_or_restarted_when_the_installation_is_at_the_branch_tip(): void
    {
        $this->installation();
        $calls = count($this->docker()->calls());

        $run = $this->update();

        $this->assertTrue($run->succeeded(), $run->errorOutput);
        $this->assertStringContainsString($this->installedCommit, $run->output);
        $this->assertSame(['info --format {{.ServerVersion}}'], array_slice($this->docker()->calls(), $calls));
        $this->assertSame($this->installedCommit, $this->commitFile());
    }

    public function test_only_the_image_whose_inputs_changed_is_built_and_the_commit_moves_after_the_journal_answers(): void
    {
        $this->installation();
        $before = count($this->docker()->calls());
        mkdir($this->folder().'/storage');
        file_put_contents($this->folder().'/storage/keep.txt', 'mine');
        $settings = (string) file_get_contents($this->folder().'/.env');
        $tip = $this->publishWebChange();

        $run = $this->update();

        $this->assertTrue($run->succeeded(), $run->errorOutput);
        $calls = array_slice($this->docker()->calls(), $before);
        $this->assertContains('compose build web', $calls);
        $this->assertNotContains('compose build app', $calls);
        $this->assertSame($tip, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/new.txt');
        $this->assertFileDoesNotExist($this->folder().'/services/web/old.txt');
        $this->assertSame('mine', file_get_contents($this->folder().'/storage/keep.txt'));
        $this->assertSame($settings, file_get_contents($this->folder().'/.env'));
        $this->assertDirectoryDoesNotExist($this->folder().'/.update/work');
    }

    public function test_a_new_migration_runs_once_after_a_database_backup_and_before_the_services_restart(): void
    {
        $this->installation();
        $before = count($this->docker()->calls());
        $this->repository()->write('database/migrations/2026_12_11_000000_create_widgets_table.php', "<?php\n");
        $tip = $this->repository()->publish();

        $run = $this->update();

        $this->assertTrue($run->succeeded(), $run->errorOutput);
        $calls = array_slice($this->docker()->calls(), $before);
        $this->assertNotContains('compose build app', $calls);
        $this->assertNotContains('compose build web', $calls);
        $dump = array_search('compose exec -T postgres pg_dump -U journal -d journal', $calls, true);
        $migrate = array_search('compose run --rm app php artisan migrate --force', $calls, true);
        $restart = array_search('compose up -d', $calls, true);
        $this->assertIsInt($dump);
        $this->assertGreaterThan($dump, $migrate);
        $this->assertGreaterThan($migrate, $restart);
        $this->assertSame(1, count(array_keys($calls, 'compose run --rm app php artisan migrate --force', true)));
        $this->assertSame($tip, $this->commitFile());
        $backups = glob($this->folder().'/backups/*.sql');
        $this->assertCount(1, $backups);
        $this->assertStringContainsString('PostgreSQL database dump', (string) file_get_contents($backups[0]));
    }

    public function test_a_failed_build_keeps_the_old_release_and_names_the_service(): void
    {
        $this->installation('build-failed');
        $before = count($this->docker()->calls());
        $this->publishWebChange();

        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('web', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');
        $this->assertFileDoesNotExist($this->folder().'/services/web/new.txt');
        $calls = array_slice($this->docker()->calls(), $before);
        $this->assertNotContains('compose up -d', $calls);
        $this->assertNotContains('compose run --rm app php artisan migrate --force', $calls);
    }

    public function test_a_failed_migration_keeps_the_commit_and_says_where_the_backup_is(): void
    {
        $this->installation('migration-failed');
        $this->repository()->write('database/migrations/2026_12_11_000000_create_widgets_table.php', "<?php\n");
        $this->repository()->publish();

        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString($this->folder().'/backups', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileDoesNotExist($this->folder().'/database/migrations/2026_12_11_000000_create_widgets_table.php');
        $this->assertCount(1, glob($this->folder().'/backups/*.sql'));
        $this->assertNotContains('compose up -d', array_slice($this->docker()->calls(), 3));
    }

    public function test_an_update_started_while_another_runs_answers_busy_and_does_nothing(): void
    {
        $this->installation();
        $calls = count($this->docker()->calls());
        $this->publishWebChange();
        mkdir($this->folder().'/.update/lock', 0777, true);
        file_put_contents($this->folder().'/.update/lock/pid', (string) getmypid());

        $run = $this->update();

        $this->assertSame(3, $run->exitCode);
        $this->assertStringContainsString('Another update is running', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertSame(['info --format {{.ServerVersion}}'], array_slice($this->docker()->calls(), $calls));
        $this->assertFileExists($this->folder().'/.update/lock/pid');
    }

    public function test_a_lock_left_by_a_dead_update_is_taken_over_and_its_phase_reported(): void
    {
        $this->installation();
        $this->publishWebChange();
        mkdir($this->folder().'/.update/lock', 0777, true);
        file_put_contents($this->folder().'/.update/lock/pid', (string) $this->deadProcessId());
        file_put_contents($this->folder().'/.update/lock/phase', 'migrate abc');

        $run = $this->update();

        $this->assertTrue($run->succeeded(), $run->errorOutput);
        $this->assertStringContainsString('An earlier update stopped at: migrate abc', $run->output);
        $this->assertNotSame($this->installedCommit, $this->commitFile());
    }

    public function test_a_download_that_fails_changes_nothing(): void
    {
        $this->installation();
        $calls = count($this->docker()->calls());
        $this->repository()->unpublish();

        $run = $this->update();

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('Retry', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertSame(['info --format {{.ServerVersion}}'], array_slice($this->docker()->calls(), $calls));
        $this->assertFileExists($this->folder().'/services/web/old.txt');
    }

    public function test_a_journal_that_does_not_answer_after_the_update_gets_its_old_release_back(): void
    {
        $this->installation('update-unhealthy');
        $this->publishWebChange();

        $run = $this->update(['JOURNAL_UPDATE_WAIT' => '2']);

        $this->assertSame(1, $run->exitCode);
        $this->assertStringContainsString('does not answer', $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
        $this->assertFileExists($this->folder().'/services/web/old.txt');
        $this->assertContains('tag journal-fake-web:previous journal-fake-web', $this->docker()->calls());
    }

    // ----------[ Support methods ]----------

    /**
     * Installs the fixture release with install.sh; the given recordings change the answers of the update after it.
     */
    private function installation(string ...$changes): void
    {
        $recordings = array_map(fn (string $name): string => $this->recording($name), $changes);
        $this->docker = RecordedDocker::fromFiles([...$recordings, $this->recording('installed'), $this->recording('updated')]);
        $this->repository = new ReleaseRepository($this->docker->home);
        $this->repository
            ->addProjectFiles(['.env.example', 'scripts/lib', 'installer', 'update.sh'])
            ->addFixture('compose.yaml', 'compose.yaml')
            ->addFixture('services', 'services')
            ->write('services/web/old.txt', "old\n");
        $this->installedCommit = $this->repository->publish();

        $run = $this->docker->run(dirname(__DIR__, 2).'/install.sh', $this->sourceOf() + [
            'JOURNAL_FOLDER' => $this->folder(),
            'APP_PORT' => (string) $this->freePort(),
        ]);

        $this->assertTrue($run->succeeded(), $run->errorOutput);
        $this->assertSame($this->installedCommit, $this->commitFile());
    }

    /**
     * Publishes a new tip that changes only the web image's inputs.
     */
    private function publishWebChange(): string
    {
        $this->repository()->remove('services/web/old.txt')->write('services/web/new.txt', "new\n");

        return $this->repository()->publish();
    }

    /**
     * Runs update.sh in the installation.
     *
     * @param  array<string, string>  $environment
     */
    private function update(array $environment = []): ShellRun
    {
        return $this->docker()->run($this->folder().'/update.sh', $this->sourceOf() + $environment);
    }

    /**
     * The environment that names the repository the installation updates from.
     *
     * @return array<string, string>
     */
    private function sourceOf(): array
    {
        return ['JOURNAL_REPOSITORY' => $this->repository()->address(), 'JOURNAL_BRANCH' => 'version-6'];
    }

    private function docker(): RecordedDocker
    {
        return $this->docker ?? throw new \LogicException('The installation is not made.');
    }

    private function repository(): ReleaseRepository
    {
        return $this->repository ?? throw new \LogicException('The installation is not made.');
    }

    /**
     * The folder the journal is installed in.
     */
    private function folder(): string
    {
        return $this->docker()->home.'/journal';
    }

    /**
     * The commit .installed-commit holds.
     */
    private function commitFile(): string
    {
        return trim((string) file_get_contents($this->folder().'/.installed-commit'));
    }

    /**
     * The path of a recording of the real docker's answers.
     */
    private function recording(string $name): string
    {
        return dirname(__DIR__)."/Recordings/Docker/$name.json";
    }

    /**
     * A port nothing listens on.
     */
    private function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        return $port;
    }

    /**
     * The id of a process that has ended.
     */
    private function deadProcessId(): int
    {
        $process = new Process(['true']);
        $process->start();
        $pid = (int) $process->getPid();
        $process->wait();

        return $pid;
    }
}
