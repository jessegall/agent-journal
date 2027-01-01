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

/**
 * A development journal takes its code from a checkout of its own, or from the project's files again, and keeps its
 * settings.
 */
#[TestSubject('.docker/dev/run-from.sh')]
final class RunFromScriptTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/run-from-'.Str::random(8);

        File::ensureDirectoryExists("{$this->folder}/bin");
        File::ensureDirectoryExists("{$this->folder}/project/.docker/dev");
        File::ensureDirectoryExists("{$this->folder}/project/vendor");
        File::ensureDirectoryExists("{$this->folder}/project/.docker/web");
        File::ensureDirectoryExists("{$this->folder}/project/scripts/lib");

        foreach ([
            '.docker/dev/run-from.sh',
            'scripts/lib/development-release.sh',
            'scripts/lib/settings.sh',
            'scripts/lib/random.sh',
            'scripts/lib/artifact-viewer.sh',
            'scripts/lib/ports.sh',
            'scripts/lib/demos.sh',
            'scripts/lib/installation.sh',
        ] as $script) {
            File::copy(base_path($script), "{$this->folder}/project/{$script}");
        }

        File::put("{$this->folder}/project/.docker/web/Caddyfile", "# the front door\n");
        File::put("{$this->folder}/project/vendor/autoload.php", '<?php');
        File::put("{$this->folder}/project/.gitignore", ".env\nvendor\n.installed-commit\nstorage\n");
        File::put("{$this->folder}/project/.env", "APP_NAME=Journal\nAPP_KEY=secret\n");
        File::put("{$this->folder}/project/.installed-commit", "aaaa\n");
        File::put("{$this->folder}/bin/docker", "#!/bin/sh\nprintf '%s\\n' \"\$*\" >> '{$this->folder}/docker-calls'\n");

        File::chmod("{$this->folder}/bin/docker", 0755);

        $commit = ['-c', 'user.name=Test', '-c', 'user.email=test@example.com', 'commit', '--quiet', '-m', 'first'];

        foreach ([['init', '--quiet', '--initial-branch=version-6'], ['add', '--all'], $commit] as $arguments) {
            Process::path("{$this->folder}/project")->run(['git', ...$arguments])->throw();
        }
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

    public function test_a_checkout_of_its_own_gets_the_settings_and_packages_and_the_services_start_on_it(): void
    {
        $this->assertTrue($this->runFrom('checkout')->successful());

        $checkout = $this->checkout();
        $releases = "{$this->folder}/checkout.releases";

        $this->assertFileExists("{$checkout}/.docker/dev/run-from.sh");
        $this->assertFileExists("{$checkout}/vendor/autoload.php");
        $this->assertFileExists("{$releases}/.web/Caddyfile");

        $this->assertSame(
            basename($checkout)."\n",
            File::get("{$this->folder}/project/storage/installation/reports/development-current"),
        );

        $this->assertSame('/app/storage/installation/development/.env', readlink("{$checkout}/.env"));

        $this->assertSame(
            "APP_NAME=Journal\nAPP_KEY=secret\nJOURNAL_SOURCE_FOLDER={$checkout}\n"
                ."JOURNAL_RELEASES_FOLDER={$releases}\nJOURNAL_WEB_FOLDER={$releases}/.web\n",
            File::get("{$this->folder}/project/.env"),
        );

        $calls = explode("\n", trim(File::get("{$this->folder}/docker-calls")));

        $this->assertStringStartsWith('compose run --rm --no-deps updater sh -c', $calls[0]);
        $this->assertStringContainsString('page-files.sh build HEAD', $calls[0]);

        $this->assertSame(
            [
                'compose rm --stop --force --volumes vite',
                'compose exec -T postgres psql -qtAX -U  -d journal -c '
                    ."SELECT value::jsonb #>> '{}' FROM setting_values WHERE key = 'installation.id'",
                'compose run --rm --no-deps -T queue mkdir -p /srv/journal/driver-stdio/demo-sockets',
                'compose up --detach --remove-orphans',
            ],
            array_slice($calls, 1),
        );

        $this->assertFileDoesNotExist("{$checkout}/public/hot");
    }

    public function test_a_journal_that_answers_from_a_checkout_keeps_its_server_and_only_its_updater_starts_again(): void
    {
        $this->runFrom('checkout')->throw();

        File::delete("{$this->folder}/docker-calls");

        File::append("{$this->folder}/bin/docker", "case \"\$*\" in *'ps --quiet'*) echo 0a1b ;; esac\n");

        $this->runFrom('checkout')->throw();

        $calls = File::lines("{$this->folder}/docker-calls")->filter();

        $this->assertContains('compose up --detach --no-deps updater', $calls);
        $this->assertNotContains('compose up --detach --remove-orphans', $calls);
    }

    public function test_page_files_that_do_not_build_leave_the_running_journal_as_it_was(): void
    {
        File::append("{$this->folder}/bin/docker", "exit 1\n");

        $this->assertFalse($this->runFrom('checkout')->successful());
        $this->assertSame("APP_NAME=Journal\nAPP_KEY=secret\n", File::get("{$this->folder}/project/.env"));
        $this->assertCount(1, File::lines("{$this->folder}/docker-calls")->filter());
    }

    public function test_choosing_the_checkout_again_keeps_it_and_the_local_files_leave_the_settings_as_they_were(): void
    {
        $this->runFrom('checkout')->throw();

        $checkout = $this->checkout();

        File::put("{$checkout}/.installed-commit", "bbbb\n");

        $this->runFrom('checkout')->throw();

        $this->assertSame("bbbb\n", File::get("{$checkout}/.installed-commit"));

        $this->runFrom('local')->throw();

        $this->assertSame("APP_NAME=Journal\nAPP_KEY=secret\n", File::get("{$this->folder}/project/.env"));
        $this->assertDirectoryExists($checkout);
    }

    public function test_anything_else_says_how_it_is_used_and_starts_nothing(): void
    {
        $this->assertSame(64, $this->runFrom('elsewhere')->exitCode());
        $this->assertFileDoesNotExist("{$this->folder}/docker-calls");
    }

    /**
     * The checkout of the project's newest commit, in the folder of releases.
     */
    private function checkout(): string
    {
        $commit = Process::path("{$this->folder}/project")->run(['git', 'rev-parse', 'HEAD'])->throw()->output();

        return "{$this->folder}/checkout.releases/".trim($commit);
    }

    /**
     * Runs the script in the project with the choice.
     */
    private function runFrom(string $choice): ProcessResult
    {
        return Process::path($this->folder)
            ->env(['PATH' => "{$this->folder}/bin:".getenv('PATH')])
            ->timeout(20)
            ->run(['sh', "{$this->folder}/project/.docker/dev/run-from.sh", $choice, "{$this->folder}/checkout"]);
    }
}
