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

    public function test_a_checkout_of_its_own_moves_to_the_projects_newest_commit_and_not_to_what_is_not_committed(): void
    {
        [$first, $newest] = $this->projectWithACheckout();

        File::put("{$this->folder}/project/app.txt", 'half done');
        File::put("{$this->folder}/checkout/storage/installation/requests/request", "yes\n");

        $this->assertTrue($this->roundOfCheckout()->successful());

        $this->assertNotSame($first, $newest);
        $this->assertSame($newest, trim(File::get("{$this->folder}/checkout/.installed-commit")));
        $this->assertSame('new', File::get("{$this->folder}/checkout/app.txt"));
    }

    public function test_a_checkout_of_its_own_goes_back_when_the_migration_fails(): void
    {
        [$first, $newest] = $this->projectWithACheckout();

        File::put("{$this->folder}/checkout/storage/installation/requests/request", "yes\n");

        $this->assertTrue($this->roundOfCheckout(['MIGRATE_STATUS' => '1'])->successful());

        $status = File::get("{$this->folder}/checkout/storage/installation/reports/status");

        $this->assertSame($first, trim(File::get("{$this->folder}/checkout/.installed-commit")));
        $this->assertSame('old', File::get("{$this->folder}/checkout/app.txt"));
        $this->assertStringContainsString("newest={$newest}", $status);
        $this->assertStringContainsString('result=failed', $status);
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

    public function test_a_checkout_of_its_own_builds_the_page_files_before_requests_wait_and_serves_them_after(): void
    {
        $this->projectWithACheckout();
        $this->commitPageFilesScript('printf "page files $1\\n" >> php-calls');

        File::put("{$this->folder}/checkout/storage/installation/requests/request", "yes\n");

        $this->assertTrue($this->roundOfCheckout()->successful());

        $calls = File::lines("{$this->folder}/checkout/php-calls")
            ->filter(static fn (string $call): bool => Str::startsWith($call, ['artisan ', 'page files ']))
            ->reject('artisan journal:update-reported')
            ->values()
            ->all();

        $this->assertSame([
            'page files build',
            'artisan down',
            'artisan migrate --force',
            'page files serve',
            'artisan journal:hand-over',
            'artisan up',
            'artisan agent-images:build',
        ], $calls);
    }

    public function test_the_list_of_classes_waits_until_requests_go_on_but_forgets_deleted_classes_before(): void
    {
        $this->projectWithACheckout();
        $map = $this->updateWithoutGoneClass(composerJson: '{}');
        $calls = $this->callsOfCheckout();

        $this->assertStringContainsString("'/app/Kept.php'", $map);
        $this->assertStringNotContainsString("'/app/Gone.php'", $map);
        $this->assertGreaterThan(
            array_search('artisan up', $calls, strict: true),
            array_search('composer dump-autoload --quiet', $calls, strict: true),
        );
    }

    public function test_a_new_namespace_has_the_list_of_classes_made_before_the_database_migrates(): void
    {
        $this->projectWithACheckout();
        $this->updateWithoutGoneClass(composerJson: '{"autoload": {"psr-4": {"New\\\\": "new/"}}}');

        $calls = $this->callsOfCheckout();

        $this->assertLessThan(
            array_search('artisan migrate --force', $calls, strict: true),
            array_search('composer dump-autoload --quiet', $calls, strict: true),
        );
    }

    public function test_an_update_that_changes_the_image_of_the_app_names_the_command_that_builds_it(): void
    {
        $this->projectWithACheckout();

        File::ensureDirectoryExists("{$this->folder}/project/.docker/app");
        File::put("{$this->folder}/project/.docker/app/requests.ini", 'max_input_time=3600');

        $this->commitOf("{$this->folder}/project", 'with a setting of PHP');

        $this->assertStringContainsString('docker compose build && docker compose up -d', $this->logOfUpdate());
    }

    public function test_an_update_that_changes_only_code_names_no_command(): void
    {
        $this->projectWithACheckout();

        $this->assertStringNotContainsString('docker compose', $this->logOfUpdate());
        $this->assertFileExists("{$this->folder}/checkout/storage/installation/reports/development-services");
    }

    public function test_an_update_that_adds_a_service_names_the_host_compose_command(): void
    {
        [$before] = $this->projectWithACheckout();
        $project = "{$this->folder}/project";
        File::put("{$project}/compose.yaml", "services:\n    copies:\n        image: journal-development\n");
        $after = $this->commitOf($project, 'with another worker');

        $log = $this->logOfUpdate();

        $this->assertStringContainsString('docker compose up -d', $log);
        $this->assertStringNotContainsString('docker compose build', $log);
        $request = File::get("{$this->folder}/checkout/storage/installation/reports/development-services");
        $this->assertSame("$before $after\n", $request);
    }

    public function test_page_files_that_do_not_build_leave_the_checkout_and_its_requests_alone(): void
    {
        [$first] = $this->projectWithACheckout();
        $this->commitPageFilesScript('exit 1');

        File::put("{$this->folder}/checkout/storage/installation/requests/request", "yes\n");

        $this->assertTrue($this->roundOfCheckout()->successful());

        $status = File::get("{$this->folder}/checkout/storage/installation/reports/status");

        $this->assertStringContainsString('result=failed', $status);
        $this->assertStringContainsString('step=build', $status);
        $this->assertSame($first, trim(File::get("{$this->folder}/checkout/.installed-commit")));
        $this->assertSame('old', File::get("{$this->folder}/checkout/app.txt"));
        $this->assertStringNotContainsString('artisan down', File::get("{$this->folder}/checkout/php-calls"));
    }

    /**
     * Updates a checkout whose list holds a class the newest commit deletes, and gives that list as it is afterwards.
     *
     * @param  string  $composerJson  what the newest commit has in composer.json, where the checkout has {}
     * @return string
     */
    private function updateWithoutGoneClass(string $composerJson): string
    {
        $project = "{$this->folder}/project";
        $checkout = "{$this->folder}/checkout";
        $map = "{$checkout}/vendor/composer/autoload_classmap.php";

        File::ensureDirectoryExists("{$project}/app");
        File::put("{$project}/composer.json", '{}');
        File::put("{$project}/app/Gone.php", '<?php');

        $before = $this->commitOf($project, 'with a class');

        $this->git($checkout, 'fetch', '--quiet', $project, $before);
        $this->git($checkout, 'checkout', '--quiet', '--detach', $before);

        File::ensureDirectoryExists(dirname($map));
        File::put($map, "    'Gone' => \$baseDir . '/app/Gone.php',\n    'Kept' => \$baseDir . '/app/Kept.php',\n");
        File::delete("{$project}/app/Gone.php");
        File::put("{$project}/composer.json", $composerJson);

        $this->commitOf($project, 'without the class');

        File::ensureDirectoryExists("{$this->folder}/bin");
        File::put("{$this->folder}/bin/composer", "#!/bin/sh\nprintf 'composer %s\\n' \"\$*\" >> php-calls\n");
        File::chmod("{$this->folder}/bin/composer", 0755);
        File::put("{$checkout}/storage/installation/requests/request", "yes\n");

        $this->assertTrue($this->roundOfCheckout()->successful());

        return File::get($map);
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
     * Commits a script of the page files with the line to the project.
     */
    private function commitPageFilesScript(string $line): void
    {
        File::ensureDirectoryExists("{$this->folder}/project/.docker/dev");
        File::put("{$this->folder}/project/.docker/dev/page-files.sh", "#!/bin/sh\n{$line}\n");

        $this->commitOf("{$this->folder}/project", 'with page files');
    }

    /**
     * Updates the checkout and gives what the update printed.
     */
    private function logOfUpdate(): string
    {
        $updates = "{$this->folder}/checkout/storage/installation/reports";

        File::put(dirname($updates).'/requests/request', "yes\n");

        $this->assertTrue($this->roundOfCheckout(['UPDATER_RESTART_SECONDS' => '1'])->successful());

        return File::get("{$updates}/last.log");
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
     * Runs one round of the updater in the checkout that follows the project, with the real Git and PHP standing in.
     *
     * @param  array<string, string>  $environment
     * @return ProcessResult
     */
    private function roundOfCheckout(array $environment = []): ProcessResult
    {
        $programs = "{$this->folder}/bin";

        File::ensureDirectoryExists($programs);
        File::copy(base_path('tests/Fixtures/Development/bin/php'), "{$programs}/php");
        File::chmod("{$programs}/php", 0755);

        return Process::path("{$this->folder}/checkout")
            ->env([
                'PATH' => $programs.':'.getenv('PATH'),
                'UPDATER_ROUND' => 'once',
                'UPDATER_BEAT_SECONDS' => '0.1',
                'JOURNAL_PROJECT_REPOSITORY' => "{$this->folder}/project/.git",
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
