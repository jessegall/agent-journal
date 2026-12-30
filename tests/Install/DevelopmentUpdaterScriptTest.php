<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('.docker/dev/updater.sh')]
final class DevelopmentUpdaterScriptTest extends EngineTestCase
{
    /**
     * The commit the journal last started on.
     */
    private const string INSTALLED = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    /**
     * The commit the checkout points to.
     */
    private const string CHECKOUT = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/dev-updater-'.Str::random(8);

        File::ensureDirectoryExists("{$this->folder}/storage/installation/requests");

        File::put("{$this->folder}/.installed-commit", self::INSTALLED."\n");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_a_round_offers_the_commit_the_checkout_points_to_and_notifies_the_journal(): void
    {
        $this->assertTrue($this->round()->successful());

        $status = $this->writtenStatus();

        $this->assertSame(self::INSTALLED, $status['installed']);
        $this->assertSame(self::CHECKOUT, $status['newest']);
        $this->assertSame('no', $status['running']);
        $this->assertSame(['artisan journal:update-reported'], $this->phpCalls());
    }

    public function test_an_update_request_migrates_and_writes_the_checkout_commit_as_installed(): void
    {
        File::put("{$this->folder}/storage/installation/requests/request", "yes\n");

        $this->assertTrue($this->round()->successful());

        $status = $this->writtenStatus();

        $this->assertSame(self::CHECKOUT, trim(File::get("{$this->folder}/.installed-commit")));
        $this->assertSame(self::CHECKOUT, $status['installed']);
        $this->assertSame('updated', $status['result']);
        $this->assertArrayHasKey('finished', $status);
        $this->assertFileDoesNotExist("{$this->folder}/storage/installation/requests/request");
        $this->assertContains('artisan migrate --force', $this->phpCalls());
        $this->assertContains('artisan agent-images:build', $this->phpCalls());
    }

    public function test_requests_wait_from_before_the_files_change_until_the_server_is_a_new_one(): void
    {
        File::put("{$this->folder}/storage/installation/requests/request", "yes\n");
        File::ensureDirectoryExists("{$this->folder}/storage/logs");
        File::put("{$this->folder}/storage/logs/octane-server-state.json", 'old');

        $this->assertTrue($this->round(['UPDATER_RESTART_SECONDS' => '1'])->successful());

        $calls = array_values(array_filter(
            $this->phpCalls(),
            static fn (string $call): bool => str_starts_with($call, 'artisan ') && $call !== 'artisan journal:update-reported',
        ));

        $expected = [
            'artisan down',
            'artisan migrate --force',
            'artisan journal:hand-over',
            'artisan up',
            'artisan agent-images:build',
        ];

        $this->assertSame($expected, $calls);
        $this->assertFileDoesNotExist("{$this->folder}/storage/framework/handed-over");
    }

    public function test_the_log_gives_the_time_of_each_step_requests_wait_for(): void
    {
        File::put("{$this->folder}/storage/installation/requests/request", "yes\n");

        $this->assertTrue($this->round()->successful());

        $log = File::get("{$this->folder}/storage/installation/reports/last.log");

        preg_match_all('/^\d\d:\d\d:\d\d (.+)$/m', $log, $steps);

        $expected = ['requests wait', 'list of classes', 'migrations', 'new server', 'requests go on'];

        $this->assertSame($expected, $steps[1]);
    }

    public function test_requests_go_on_after_an_update_that_failed(): void
    {
        File::put("{$this->folder}/storage/installation/requests/request", "yes\n");

        $this->round(['MIGRATE_STATUS' => '1']);

        $this->assertContains('artisan up', $this->phpCalls());
        $this->assertNotContains('artisan journal:hand-over', $this->phpCalls());
    }

    public function test_a_failed_migration_keeps_the_installed_commit_and_reports_the_failure(): void
    {
        File::put("{$this->folder}/storage/installation/requests/request", "yes\n");

        $this->assertTrue($this->round(['MIGRATE_STATUS' => '1'])->successful());

        $status = $this->writtenStatus();

        $this->assertSame(self::INSTALLED, trim(File::get("{$this->folder}/.installed-commit")));
        $this->assertSame('failed', $status['result']);
        $this->assertSame('install', $status['step']);
    }

    public function test_a_checkout_of_its_own_without_a_folder_for_its_versions_is_refused_and_left_alone(): void
    {
        [$first, $newest] = $this->projectWithACheckout();
        $checkout = "{$this->folder}/checkout";
        $updates = "{$checkout}/storage/installation/reports";

        File::put(dirname($updates).'/requests/request', "yes\n");

        $run = $this->roundOfCheckout();

        $this->assertTrue($run->successful(), $run->errorOutput());

        $status = File::get("{$updates}/status");

        $this->assertStringContainsString("newest={$newest}", $status);
        $this->assertStringContainsString('result=failed', $status);
        $this->assertStringContainsString('running=no', $status);
        $this->assertStringContainsString('run-from.sh checkout', File::get("{$updates}/last.log"));
        $this->assertFileDoesNotExist("{$checkout}/.update/requests/request");
        $this->assertFileDoesNotExist("{$updates}/taken-request");
        $this->assertFileDoesNotExist("{$updates}/development-release");
        $this->assertSame($first, trim(File::get("{$checkout}/.installed-commit")));
        $this->assertSame('old', File::get("{$checkout}/app.txt"));
        $this->assertNotContains('artisan down', $this->callsOfCheckout());
        $this->assertNotContains('artisan migrate --force', $this->callsOfCheckout());
    }

    public function test_a_checkout_with_releases_leaves_the_update_for_the_host(): void
    {
        [$first, $newest] = $this->projectWithACheckout();
        $checkout = "{$this->folder}/checkout";
        $updates = "{$checkout}/storage/installation/reports";

        File::put(dirname($updates).'/requests/request', "yes\n");

        $run = $this->roundOfCheckout(['JOURNAL_RELEASES_FOLDER' => '/srv/journal/releases']);

        $this->assertTrue($run->successful(), $run->errorOutput());
        $this->assertSame("{$first} {$newest}\n", File::get("{$updates}/development-release"));
        $this->assertFileDoesNotExist(dirname($updates).'/requests/request');
        $this->assertSame($first, trim(File::get("{$checkout}/.installed-commit")));
        $this->assertSame('old', File::get("{$checkout}/app.txt"));
        $this->assertNotContains('artisan down', $this->callsOfCheckout());
        $this->assertNotContains('artisan migrate --force', $this->callsOfCheckout());
    }

    public function test_a_checkout_of_its_own_with_nothing_newer_only_forgets_the_request(): void
    {
        [, $newest] = $this->projectWithACheckout();
        $checkout = "{$this->folder}/checkout";
        $updates = "{$checkout}/storage/installation/reports";

        File::put("{$checkout}/.installed-commit", "{$newest}\n");
        File::put(dirname($updates).'/requests/request', "yes\n");

        $run = $this->roundOfCheckout(['JOURNAL_RELEASES_FOLDER' => '/srv/journal/releases']);

        $this->assertTrue($run->successful(), $run->errorOutput());
        $this->assertStringNotContainsString('result=failed', File::get("{$updates}/status"));
        $this->assertFileDoesNotExist("{$checkout}/.update/requests/request");
        $this->assertFileDoesNotExist("{$updates}/taken-request");
        $this->assertFileDoesNotExist("{$updates}/development-release");
        $this->assertSame(['artisan journal:update-reported'], $this->callsOfCheckout());
    }

    public function test_the_list_of_classes_is_made_before_the_database_migrates(): void
    {
        File::ensureDirectoryExists("{$this->folder}/bin");
        File::put("{$this->folder}/bin/composer", "#!/bin/sh\nprintf 'composer %s\\n' \"\$*\" >> php-calls\n");
        File::chmod("{$this->folder}/bin/composer", 0755);
        File::put("{$this->folder}/storage/installation/requests/request", "yes\n");

        $path = "{$this->folder}/bin:".base_path('tests/Fixtures/Development/bin').':'.getenv('PATH');

        $this->assertTrue($this->round(['PATH' => $path])->successful());

        $calls = $this->phpCalls();

        $this->assertLessThan(
            array_search('artisan migrate --force', $calls, strict: true),
            array_search('composer dump-autoload --quiet', $calls, strict: true),
        );
    }

    public function test_an_update_that_changes_the_image_of_the_app_names_the_command_that_builds_it(): void
    {
        $this->projectFiles();

        File::ensureDirectoryExists("{$this->folder}/project/.docker/app");

        File::put("{$this->folder}/project/.docker/app/requests.ini", 'max_input_time=3600');

        $this->commitOf("{$this->folder}/project", 'with a setting of PHP');

        $this->assertStringContainsString('docker compose build && docker compose up -d', $this->logOfUpdate());
    }

    public function test_an_update_that_changes_only_code_names_no_command(): void
    {
        $this->projectFiles();
        $this->commitOf("{$this->folder}/project", 'new');

        $this->assertStringNotContainsString('docker compose', $this->logOfUpdate());
        $this->assertFileExists("{$this->folder}/project/storage/installation/reports/development-services");
    }

    public function test_an_update_that_adds_a_service_names_the_host_compose_command(): void
    {
        $before = $this->projectFiles();
        $project = "{$this->folder}/project";

        File::put("{$project}/compose.yaml", "services:\n    copies:\n        image: journal-development\n");

        $after = $this->commitOf($project, 'with another worker');

        $log = $this->logOfUpdate();

        $this->assertStringContainsString('docker compose build app hooks && docker compose up -d', $log);

        $request = File::get("{$project}/storage/installation/reports/development-services");

        $this->assertSame("$before $after\n", $request);
    }

    /**
     * Each call of PHP and Composer the update of the checkout made, in order.
     *
     * @return list<string>
     */
    private function callsOfCheckout(): array
    {
        return File::lines("{$this->folder}/checkout/php-calls")->filter()->values()->all();
    }

    /**
     * Updates the journal that runs from the project's own files and gives what the update printed.
     */
    private function logOfUpdate(): string
    {
        $updates = "{$this->folder}/project/storage/installation/reports";

        File::put(dirname($updates).'/requests/request', "yes\n");

        $run = $this->roundIn('project', [
            'JOURNAL_PROJECT_REPOSITORY' => false,
            'UPDATER_RESTART_SECONDS' => '1',
        ]);

        $this->assertTrue($run->successful(), $run->errorOutput());

        return File::get("{$updates}/last.log");
    }

    /**
     * A project that runs the journal from its own files, started on its first commit, which this gives.
     */
    private function projectFiles(): string
    {
        $project = "{$this->folder}/project";

        File::ensureDirectoryExists("{$project}/storage/installation/requests");

        $this->git($project, 'init', '--quiet', '--initial-branch=version-6');

        File::put("{$project}/.gitignore", "storage/\n.installed-commit\nphp-calls\n.update/\n");

        $first = $this->commitOf($project, 'old');

        File::put("{$project}/.installed-commit", "{$first}\n");

        return $first;
    }

    /**
     * A project with two commits beside a checkout of its first, which runs the journal.
     *
     * @return array{string, string} the first commit and the newest
     */
    private function projectWithACheckout(): array
    {
        $project = "{$this->folder}/project";
        $checkout = "{$this->folder}/checkout";

        File::ensureDirectoryExists($project);

        $this->git($project, 'init', '--quiet', '--initial-branch=version-6');

        $first = $this->commitOf($project, 'old');

        $this->git($this->folder, 'clone', '--quiet', $project, $checkout);

        File::ensureDirectoryExists("{$checkout}/storage/installation/requests");

        File::put("{$checkout}/.installed-commit", "{$first}\n");

        return [$first, $this->commitOf($project, 'new')];
    }

    /**
     * Commits the text in the project and gives the commit.
     */
    private function commitOf(string $project, string $text): string
    {
        File::put("{$project}/app.txt", $text);

        $this->git($project, 'add', '--all');
        $this->git($project, '-c', 'user.name=Test', '-c', 'user.email=test@example.com', 'commit', '--quiet', '-m', $text);

        return trim($this->git($project, 'rev-parse', 'HEAD'));
    }

    /**
     * Runs Git in the folder and gives what it prints.
     */
    private function git(string $folder, string ...$arguments): string
    {
        return Process::path($folder)->run(['git', ...$arguments])->throw()->output();
    }

    /**
     * Runs one round of the updater in the checkout that follows the project.
     *
     * @param  array<string, string>  $environment
     * @return ProcessResult
     */
    private function roundOfCheckout(array $environment = []): ProcessResult
    {
        return $this->roundIn('checkout', [
            'JOURNAL_PROJECT_REPOSITORY' => "{$this->folder}/project/.git",
            ...$environment,
        ]);
    }

    /**
     * Runs one round of the updater in the folder of that name, with the real Git and PHP standing in.
     *
     * @param  string  $name
     * @param  array<string, string|false>  $environment
     * @return ProcessResult
     */
    private function roundIn(string $name, array $environment): ProcessResult
    {
        $programs = "{$this->folder}/bin";

        File::ensureDirectoryExists($programs);
        File::copy(base_path('tests/Fixtures/Development/bin/php'), "{$programs}/php");
        File::chmod("{$programs}/php", 0755);

        return Process::path("{$this->folder}/{$name}")
            ->env([
                'PATH' => $programs.':'.getenv('PATH'),
                'UPDATER_ROUND' => 'once',
                'UPDATER_BEAT_SECONDS' => '0.1',
                'JOURNAL_BUNDLE' => base_path('resources/terminal'),
                'JOURNAL_TEXTS' => false,
                'JOURNAL_RELEASES_FOLDER' => false,
                ...$environment,
            ])
            ->timeout(20)
            ->run(['sh', base_path('.docker/dev/updater.sh')]);
    }

    /**
     * Runs one round of the updater in the checkout, with PHP and Git standing in.
     *
     * @param  array<string, string>  $environment
     * @return ProcessResult
     */
    private function round(array $environment = []): ProcessResult
    {
        $stubs = base_path('tests/Fixtures/Development/bin');
        $path = $stubs.':'.getenv('PATH');

        return Process::path($this->folder)
            ->env([
                'PATH' => $path,
                'UPDATER_ROUND' => 'once',
                'UPDATER_BEAT_SECONDS' => '0.1',
                'CHECKOUT_COMMIT' => self::CHECKOUT,
                'JOURNAL_PROJECT_REPOSITORY' => false,
                'JOURNAL_RELEASES_FOLDER' => false,
                ...$environment,
            ])
            ->timeout(20)
            ->run(['sh', base_path('.docker/dev/updater.sh')]);
    }

    /**
     * The status the round wrote, by name.
     *
     * @return array<string, string>
     */
    private function writtenStatus(): array
    {
        $lines = file("{$this->folder}/storage/installation/reports/status", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $status = [];

        foreach ($lines === false ? [] : $lines as $line) {
            [$name, $value] = explode('=', $line, 2);

            $status[$name] = $value;
        }

        return $status;
    }

    /**
     * Each artisan call the round made, in order.
     *
     * @return list<string>
     */
    private function phpCalls(): array
    {
        $lines = file("{$this->folder}/php-calls", FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            return [];
        }

        return $lines;
    }
}
