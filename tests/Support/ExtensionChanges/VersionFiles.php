<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionChanges;

use Illuminate\Filesystem\Filesystem;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * The code of one version of the journal that an extension can reach, by its path.
 */
final readonly class VersionFiles
{
    /**
     * The folders read from a version; the example packages only show what an extension uses.
     */
    private const array FOLDERS = ['app', 'domain', 'resources/js', 'tests/Support', 'tests/Fixtures/Packages'];

    /**
     * The file that gives each import alias its folder.
     */
    public const string ALIASES = 'tsconfig.paths.json';

    private const array EXTENSIONS = ['php', 'ts', 'vue'];

    /**
     * @param  array<string, string>  $files
     */
    private function __construct(public array $files) {}

    /**
     * The files of a folder laid out as the journal is.
     */
    public static function fromFolder(string $folder): self
    {
        $filesystem = new Filesystem();
        $files = [];

        foreach (self::FOLDERS as $name) {
            if (! $filesystem->isDirectory("{$folder}/{$name}")) {
                continue;
            }

            foreach ($filesystem->allFiles("{$folder}/{$name}") as $file) {
                $path = "{$name}/".str_replace('\\', '/', $file->getRelativePathname());

                if (self::isRead($path)) {
                    $files[$path] = $file->getContents();
                }
            }
        }

        if ($filesystem->exists("{$folder}/".self::ALIASES)) {
            $files[self::ALIASES] = $filesystem->get("{$folder}/".self::ALIASES);
        }

        ksort($files);

        return new self($files);
    }

    /**
     * The files of a commit of the repository, without checking it out.
     */
    public static function fromCommit(string $repository, string $commit): self
    {
        $listed = self::git($repository, ['ls-tree', '-r', '-z', '--name-only', $commit, '--', ...self::FOLDERS, self::ALIASES]);
        $paths = array_values(array_filter(explode("\0", $listed), self::isRead(...)));
        $names = array_map(static fn (string $path): string => "{$commit}:{$path}", $paths);
        $batch = self::git($repository, ['cat-file', '--batch'], implode("\n", $names)."\n");
        $files = [];
        $at = 0;

        foreach ($paths as $path) {
            $end = (int) strpos($batch, "\n", $at);
            $header = explode(' ', substr($batch, $at, $end - $at));
            $size = (int) end($header);
            $files[$path] = substr($batch, $end + 1, $size);
            $at = $end + $size + 2;
        }

        return new self($files);
    }

    private static function isRead(string $path): bool
    {
        if ($path === self::ALIASES) {
            return true;
        }

        return in_array(pathinfo($path, PATHINFO_EXTENSION), self::EXTENSIONS, true)
            && ! str_contains($path, '/migrations/')
            && ! str_contains($path, '/node_modules/')
            && ! str_contains($path, '/generated/');
    }

    /**
     * @param  string  $repository
     * @param  list<string>  $arguments
     * @param  string  $input
     * @return string
     */
    private static function git(string $repository, array $arguments, string $input = ''): string
    {
        $process = new Process(['git', ...$arguments], $repository, input: $input);

        $process->setTimeout(null);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Git could not read that version: '.trim($process->getErrorOutput()));
        }

        return $process->getOutput();
    }
}
