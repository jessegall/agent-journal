<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

#[ScriptTest('.docker/dev/updater.sh')]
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

        File::ensureDirectoryExists("{$this->folder}/storage/installation/updates");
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
        File::put("{$this->folder}/storage/installation/updates/request", "yes\n");

        $this->assertTrue($this->round()->successful());

        $status = $this->writtenStatus();

        $this->assertSame(self::CHECKOUT, trim(File::get("{$this->folder}/.installed-commit")));
        $this->assertSame(self::CHECKOUT, $status['installed']);
        $this->assertSame('updated', $status['result']);
        $this->assertArrayHasKey('finished', $status);
        $this->assertFileDoesNotExist("{$this->folder}/storage/installation/updates/request");
        $this->assertContains('artisan migrate --force', $this->phpCalls());
        $this->assertContains('artisan agent-images:build', $this->phpCalls());
    }

    public function test_a_failed_migration_keeps_the_installed_commit_and_reports_the_failure(): void
    {
        File::put("{$this->folder}/storage/installation/updates/request", "yes\n");

        $this->assertTrue($this->round(['MIGRATE_STATUS' => '1'])->successful());

        $status = $this->writtenStatus();

        $this->assertSame(self::INSTALLED, trim(File::get("{$this->folder}/.installed-commit")));
        $this->assertSame('failed', $status['result']);
        $this->assertSame('install', $status['step']);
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
        $lines = file("{$this->folder}/storage/installation/updates/status", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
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
