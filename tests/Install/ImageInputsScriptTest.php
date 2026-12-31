<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The number that names what the images are built from, run for real over a small release folder.
 */
#[TestSubject('scripts/lib/image-inputs.sh')]
final class ImageInputsScriptTest extends EngineTestCase
{
    private string $release;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->release = sys_get_temp_dir().'/journal-inputs-'.Str::random(8);

        File::ensureDirectoryExists("{$this->release}/app");
        File::put("{$this->release}/.dockerignore", "*\n!app\n!artisan\n!missing\n");
        File::put("{$this->release}/app/one.php", 'one');
        File::put("{$this->release}/artisan", 'artisan');

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->release));
    }

    public function test_it_names_the_files_a_build_takes_along_and_no_others(): void
    {
        $first = $this->digest();

        File::ensureDirectoryExists("{$this->release}/installer");
        File::put("{$this->release}/installer/images.json", 'pins');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $first);
        $this->assertSame($first, $this->digest());
    }

    public function test_a_changed_added_or_renamed_file_of_a_build_gives_another_number(): void
    {
        $seen = [$this->digest()];

        File::put("{$this->release}/app/one.php", 'two');
        $seen[] = $this->digest();

        File::put("{$this->release}/app/two.php", 'two');
        $seen[] = $this->digest();

        File::move("{$this->release}/app/two.php", "{$this->release}/app/a file with spaces.php");
        $seen[] = $this->digest();

        $this->assertSame($seen, array_unique($seen));
    }

    public function test_a_right_to_run_or_a_link_gives_another_number(): void
    {
        $seen = [$this->digest()];

        chmod("{$this->release}/app/one.php", 0755);
        $seen[] = $this->digest();

        symlink('one.php', "{$this->release}/app/link");
        $seen[] = $this->digest();

        File::delete("{$this->release}/app/link");
        symlink('other.php', "{$this->release}/app/link");
        $seen[] = $this->digest();

        $this->assertSame($seen, array_unique($seen));
    }

    public function test_a_file_that_cannot_be_hashed_fails_the_number(): void
    {
        File::put("{$this->release}/app/two\nlines.php", 'two');

        foreach (range(100, 350) as $number) {
            File::put("{$this->release}/app/z-{$number}.php", 'after');
        }

        $this->assertFalse($this->hashing()->isSuccessful());
    }

    public function test_a_raised_version_of_the_machine_program_has_the_connections_service_built_anew(): void
    {
        File::copy(base_path('.dockerignore'), "{$this->release}/.dockerignore");
        File::ensureDirectoryExists("{$this->release}/resources/machines");
        File::put("{$this->release}/resources/machines/program.json", '{"version":"1.0.0"}');

        $before = $this->digest();

        File::put("{$this->release}/resources/machines/program.json", '{"version":"1.1.0"}');

        $this->assertNotSame($before, $this->digest());
        $this->assertStringContainsString(
            "COPY resources/machines /journal/resources/machines/\n",
            File::get(base_path('.docker/hooks/Dockerfile')),
        );
    }

    public function test_a_pattern_among_what_a_build_takes_along_fails_the_number(): void
    {
        File::append("{$this->release}/.dockerignore", "!vite*.ts\n");

        $this->assertFalse($this->hashing()->isSuccessful());
    }

    private function digest(): string
    {
        $process = $this->hashing();

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());

        return trim($process->getOutput());
    }

    private function hashing(): Process
    {
        $process = new Process([
            'sh',
            '-c',
            '. "$1"; print_image_inputs_digest "$2"',
            'sh',
            base_path('scripts/lib/image-inputs.sh'),
            $this->release,
        ]);
        $process->run();

        return $process;
    }
}
