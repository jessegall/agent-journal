<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use Composer\Autoload\ClassLoader;
use Composer\InstalledVersions;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\Support\ScanCache\DomainFileReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * The development files of one Composer extension.
 */
final readonly class ExtensionPackage
{
    /**
     * @param  array<string, non-empty-string>  $retainedModels
     * @param  array<string, non-empty-string>  $ownedWords
     */
    private function __construct(
        public string $name,
        public string $path,
        public string $namespace,
        public array $retainedModels,
        public array $ownedWords,
    ) {}

    /**
     * Finds the package's working copy, or its installed files when Composer installed it from a repository.
     */
    public static function named(string $root, string $name, string $source = ''): self
    {
        if (preg_match('~^[a-z0-9][a-z0-9._-]*/[a-z0-9][a-z0-9._-]*$~D', $name) !== 1) {
            throw new RuntimeException('Name one Composer package, for example acme/box-labels.');
        }

        $local = $root.'/packages/'.basename($name);
        $paths = $source === '' ? [$local, self::installedPathOf($name)] : [$source];

        foreach ($paths as $path) {
            if ($path === '' || ! is_file($path.'/composer.json')) {
                continue;
            }

            $package = json_decode((string) file_get_contents($path.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);

            if (($package['name'] ?? '') !== $name) {
                continue;
            }

            $namespaces = array_keys($package['autoload']['psr-4'] ?? []);
            $namespace = array_find(
                $namespaces,
                static fn (string $prefix): bool => preg_match('/^Domain\\\\[A-Z][A-Za-z0-9]*\\\\$/D', $prefix) === 1,
            );
            $absolute = realpath($path);

            if (is_string($namespace) && $absolute !== false && is_dir($absolute.'/src')) {
                $options = $package['extra']['journal'] ?? [];
                $retained = self::namedReasons($options['retained-models'] ?? [], 'retained-models');
                $words = self::namedReasons($options['owned-words'] ?? [], 'owned-words');

                return new self($name, $absolute, $namespace, $retained, $words);
            }
        }

        throw new RuntimeException("Could not find the domain source for {$name}. Install it first or give its folder.");
    }

    /**
     * The names and reasons declared by a package for an individual rule.
     *
     * @param  mixed  $value
     * @param  string  $setting
     * @return array<string, non-empty-string>
     */
    private static function namedReasons(mixed $value, string $setting): array
    {
        $message = "In extra.journal.{$setting}, give each name and its reason.";

        if (! is_array($value)) {
            throw new RuntimeException($message);
        }

        foreach ($value as $name => $reason) {
            if (! is_string($name) || ! ctype_alnum($name) || ! is_string($reason) || trim($reason) === '') {
                throw new RuntimeException($message);
            }
        }

        return $value;
    }

    /**
     * The path Composer installed for the named package, if installed.
     */
    private static function installedPathOf(string $name): string
    {
        if (! InstalledVersions::isInstalled($name)) {
            return '';
        }

        return InstalledVersions::getInstallPath($name) ?? '';
    }

    /**
     * The physical files of this extension, optionally limited to its changes since HEAD.
     *
     * @return list<string>
     */
    public function files(bool $changed): array
    {
        if (! $changed) {
            return DomainFileReader::extensionFiles($this->path);
        }

        $ignored = new Process(['git', 'check-ignore', '--quiet', '--', 'composer.json'], $this->path);
        $ignored->run();

        if ($ignored->isSuccessful()) {
            throw new RuntimeException("Use a Git working copy of {$this->name} for --changed.");
        }

        $tracked = $this->git(['diff', '--relative', '--name-only', '-z', 'HEAD', '--', '.']);
        $untracked = $this->git(['ls-files', '--others', '--exclude-standard', '-z', '--', '.']);
        $names = array_values(array_unique(array_filter([...$tracked, ...$untracked])));
        $files = array_map(fn (string $name): string => $this->path.'/'.$name, $names);

        return array_values(array_filter($files, $this->owns(...)));
    }

    /**
     * Whether this physical file belongs to the package instead of a linked directory or another checkout.
     */
    public function owns(string $file): bool
    {
        $absolute = realpath($file);

        return $absolute === $file && is_file($file) && str_starts_with($file, $this->path.'/');
    }

    /**
     * Makes the declared source and test namespaces resolve through the working copy.
     */
    public function registerAutoload(ClassLoader $loader): void
    {
        $loader->addPsr4($this->namespace, $this->path.'/src', prepend: true);
        $loader->addPsr4($this->namespace.'Tests\\', $this->path.'/tests', prepend: true);
    }

    /**
     * Identifies the same working copy to the child processes that load its code.
     *
     * @return array<string, string>
     */
    public function environment(): array
    {
        return [
            'JOURNAL_EXTENSION_PACKAGE' => $this->name,
            'JOURNAL_EXTENSION_PATH' => $this->path,
        ];
    }

    /**
     * The relative path of the package's module from the frontend source folder.
     */
    public function typeModule(): string
    {
        $domain = explode('\\', $this->namespace)[1];

        return 'generated/types/'.strtolower($domain);
    }

    /**
     * The package's refactor tree, with optional paths relative to its Composer manifest.
     *
     * @param  list<string>  $only
     */
    public function tree(array $only = []): CodebaseTree
    {
        $paths = $this->files(false);

        if ($only !== []) {
            $paths = array_filter($paths, $this->namedAmong(?, $only));
        }

        $php = array_filter($paths, str_ends_with(?, '.php'));
        $written = array_values(array_filter($php, DomainFileReader::isHandWrittenPhp(...)));
        $generated = array_values(array_diff($php, $written));
        $vue = array_values(array_filter($paths, str_ends_with(?, '.vue')));

        return new CodebaseTree([...$written, ...$vue], $this->path, $generated, limitsWritesToRoot: true);
    }

    /**
     * Whether a file is within any named package-relative path.
     *
     * @param  string  $file
     * @param  list<string>  $only
     */
    private function namedAmong(string $file, array $only): bool
    {
        $relative = substr($file, strlen($this->path) + 1);

        return array_any($only, static fn (string $path): bool => $relative === $path || str_starts_with($relative, rtrim($path, '/').'/'));
    }

    /**
     * The null-separated paths from one Git command in the extension's checkout.
     *
     * @param  list<string>  $arguments
     * @return list<string>
     */
    private function git(array $arguments): array
    {
        $process = new Process(['git', ...$arguments], $this->path);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('The changed check needs a Git checkout of '.$this->name.'. '.$process->getErrorOutput());
        }

        return explode("\0", $process->getOutput());
    }
}
