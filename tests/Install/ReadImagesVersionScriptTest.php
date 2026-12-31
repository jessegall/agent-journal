<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\Process;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * What a push releases, read for real in a small repository with the tags of earlier releases.
 */
#[TestSubject('.github/scripts/read-images-version.sh')]
final class ReadImagesVersionScriptTest extends EngineTestCase
{
    private string $repository;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = sys_get_temp_dir().'/journal-images-'.Str::random(8);

        File::ensureDirectoryExists("{$this->repository}/installer");

        $this->git('init', '--quiet');
        $this->git('-c', 'user.name=t', '-c', 'user.email=t@t', 'commit', '--quiet', '--allow-empty', '-m', 'first');
        $this->git('tag', 'images-1.2.0');

        $this->beforeApplicationDestroyed(fn (): bool => File::deleteDirectory($this->repository));
    }

    #[TestWith(['1.10.0', 'true'])]
    #[TestWith(['1.2.0', 'false'])]
    public function test_a_higher_version_is_built_and_a_released_one_is_left_as_it_is(string $version, string $build): void
    {
        $process = $this->read($version);

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $this->assertSame("version=$version\nbuild=$build\n", file_get_contents("{$this->repository}/output"));
    }

    #[TestWith(['1.1.9'])]
    #[TestWith(['1.2'])]
    public function test_a_lower_version_or_one_that_is_none_is_refused(string $version): void
    {
        $this->assertFalse($this->read($version)->isSuccessful());
    }

    private function read(string $version): Process
    {
        File::put("{$this->repository}/installer/images-version.json", json_encode(['version' => $version]));

        $process = new Process(
            ['sh', base_path('.github/scripts/read-images-version.sh'), "{$this->repository}/output"],
            $this->repository,
        );
        $process->run();

        return $process;
    }

    private function git(string ...$arguments): void
    {
        (new Process(['git', ...$arguments], $this->repository))->mustRun();
    }
}
