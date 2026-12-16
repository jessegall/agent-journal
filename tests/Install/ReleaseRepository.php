<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * A repository folder that serves one branch's tarball the way GitHub does: made by git archive from a real git
 * repository, so the tarball names the commit it holds.
 */
final class ReleaseRepository
{
    /**
     * The mode git gives a file that runs as a program.
     */
    private const string PROGRAM_MODE = '100755';

    private readonly string $source;

    private readonly Filesystem $files;

    public function __construct(private readonly string $home, private readonly string $branch = 'version-6')
    {
        $this->source = $home.'/source';
        $this->files = new Filesystem();

        mkdir($this->source, 0777, true);

        $this->git(['init', '--quiet', '--initial-branch=main']);
    }

    /**
     * The address of the repository folder, as JOURNAL_REPOSITORY takes it.
     */
    public function address(): string
    {
        return 'file://'.$this->home.'/repository';
    }

    /**
     * Copies files and folders of this project into the release, by their path from the project's root.
     *
     * @param  list<string>  $paths
     * @return self
     */
    public function addProjectFiles(array $paths): self
    {
        $root = dirname(__DIR__, 2);

        foreach ($paths as $path) {
            $this->copy("$root/$path", $path);
        }

        return $this;
    }

    /**
     * Copies a file or folder of the install fixtures into the release.
     */
    public function addFixture(string $path, string $as): self
    {
        $this->copy(dirname(__DIR__)."/Fixtures/Install/$path", $as);

        return $this;
    }

    /**
     * Writes one file of the release.
     */
    public function write(string $path, string $contents): self
    {
        $this->files->ensureDirectoryExists(dirname("$this->source/$path"));

        file_put_contents("$this->source/$path", $contents);

        return $this;
    }

    /**
     * Removes one file of the release.
     */
    public function remove(string $path): self
    {
        unlink("$this->source/$path");

        return $this;
    }

    /**
     * Commits everything as the branch's new tip, serves its tarball and gives the commit.
     */
    public function publish(): string
    {
        $folder = $this->home.'/repository/archive/refs/heads';

        $this->files->ensureDirectoryExists($folder);

        $this->git(['add', '--all']);

        $this->git([
            '-c',
            'user.name=Test',
            '-c',
            'user.email=test@example.com',
            'commit',
            '--quiet',
            '--allow-empty',
            '--message=release',
        ]);

        $commit = trim($this->git(['rev-parse', 'HEAD']));

        $this->git([
            'archive',
            '--format=tar.gz',
            '--prefix=agent-journal-'.$this->branch.'/',
            '--output='.$folder.'/'.$this->branch.'.tar.gz',
            'HEAD',
        ]);

        return $commit;
    }

    /**
     * Every file of the release by its path, with whether git keeps it as a program.
     *
     * @return array<string, bool>
     */
    public function publishedFiles(): array
    {
        $files = [];

        foreach (array_filter(explode("\n", $this->git(['ls-tree', '-r', 'HEAD']))) as $line) {
            [$mode, , , $path] = preg_split('/\s+/', $line, 4) ?: [];

            $files[$path] = $mode === self::PROGRAM_MODE;
        }

        return $files;
    }

    /**
     * Removes the served tarball, as a branch the network no longer reaches.
     */
    public function unpublish(): void
    {
        unlink($this->home.'/repository/archive/refs/heads/'.$this->branch.'.tar.gz');
    }

    /**
     * Copies a file or folder into the release.
     */
    private function copy(string $from, string $path): void
    {
        $this->files->ensureDirectoryExists(dirname("$this->source/$path"));

        new Process(['cp', '-R', $from, "$this->source/$path"])->mustRun();
    }

    /**
     * Runs git in the release's repository and gives what it printed.
     *
     * @param  list<string>  $arguments
     * @return string
     */
    private function git(array $arguments): string
    {
        return new Process(['git', ...$arguments], $this->source)->mustRun()->getOutput();
    }
}
