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
 * The one command that takes over what a developer changed in an extension, against a docker that notes its calls.
 */
#[TestSubject('.docker/dev/extension.sh')]
final class ExtensionScriptTest extends EngineTestCase
{
    private const string PACKAGE = 'acme/box-labels';

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/extension-'.Str::random(8);

        File::ensureDirectoryExists("{$this->folder}/bin");
        File::ensureDirectoryExists("{$this->folder}/journal/.docker/dev");
        File::copy(base_path('.docker/dev/extension.sh'), "{$this->folder}/journal/.docker/dev/extension.sh");
        File::put("{$this->folder}/bin/docker", "#!/bin/sh\nprintf '%s\\n' \"\$*\" >> \"\$CALLS\"\n");
        File::chmod("{$this->folder}/bin/docker", 0755);

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->folder));
    }

    public function test_it_copies_the_package_then_migrates_writes_the_types_and_starts_again(): void
    {
        $run = $this->takeOver(self::PACKAGE);

        $this->assertTrue($run->successful(), $run->errorOutput());
        $this->assertSame([
            'compose exec app composer reinstall acme/box-labels',
            'compose exec app php artisan migrate --force',
            'compose exec app npm run types:generate',
            'compose restart app queue vite',
        ], $this->calls());
    }

    public function test_a_package_that_is_a_git_clone_is_changed_in_its_place_and_never_copied_over(): void
    {
        File::ensureDirectoryExists("{$this->folder}/journal/vendor/".self::PACKAGE.'/.git');

        $this->takeOver(self::PACKAGE);

        $this->assertSame('compose exec app php artisan migrate --force', $this->calls()[0]);
    }

    public function test_without_a_package_nothing_runs(): void
    {
        $this->assertSame(2, $this->takeOver('')->exitCode());
        $this->assertSame([], $this->calls());
    }

    /**
     * Runs the command for the package.
     */
    private function takeOver(string $package): ProcessResult
    {
        return Process::env([
            'PATH' => "{$this->folder}/bin:".getenv('PATH'),
            'CALLS' => "{$this->folder}/calls",
        ])->run(['sh', "{$this->folder}/journal/.docker/dev/extension.sh", $package]);
    }

    /**
     * What docker was asked, in order.
     *
     * @return list<string>
     */
    private function calls(): array
    {
        if (File::missing("{$this->folder}/calls")) {
            return [];
        }

        return explode("\n", trim(File::get("{$this->folder}/calls")));
    }
}
