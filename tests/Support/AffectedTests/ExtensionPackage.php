<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\ExtensionRoot;
use App\Engine\Extensions\TakenRoots;
use Composer\Autoload\ClassLoader;
use Composer\InstalledVersions;
use Illuminate\Filesystem\Filesystem;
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
     * The namespace of an extension: that of its one domain, or that under which its domains stand.
     */
    private const string NAMESPACE_PATTERN = '/^(?:[A-Z][A-Za-z0-9]*\\\\){1,2}$/D';

    /**
     * @param  string  $name
     * @param  string  $path
     * @param  string  $namespace  the one all its classes stand under: that of its domain, or of an extension of several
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
                static fn (string $prefix): bool => preg_match(self::NAMESPACE_PATTERN, $prefix) === 1,
            );

            $absolute = realpath($path);

            if (is_string($namespace) && $absolute !== false && is_dir($absolute.'/src')) {
                $options = $package['extra']['journal'] ?? [];
                $retained = self::namedReasons($options['retained-models'] ?? [], 'retained-models');
                $words = self::namedReasons($options['owned-words'] ?? [], 'owned-words');

                $found = new self($name, $absolute, $namespace, $retained, $words);
                $taken = new TakenRoots(new Filesystem());

                if ($found->holdsSeveral() && $taken->isTaken($namespace, $name, $root)) {
                    throw new RuntimeException('The namespace '.rtrim($namespace, '\\').' is already in use. Put a maker in front of it, or rename the extension.');
                }

                return $found;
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
     * @param  bool  $changed
     * @return list<string>
     */
    public function files(bool $changed): array
    {
        if (! $changed) {
            return DomainFileReader::extensionFiles($this->path);
        }

        return $this->existing($this->changesSince('HEAD'));
    }

    /**
     * Every path of the extension that differs from the commit, removed ones and ones Git does not know yet included.
     *
     * @param  string  $commit
     * @return list<string>
     */
    public function changesSince(string $commit): array
    {
        // A package installed in a project is ignored by that project's Git, which then holds none of its changes.
        $ignored = new Process(['git', 'check-ignore', '--quiet', '--', 'composer.json'], $this->path);

        $ignored->run();

        $inside = new Process(['git', 'rev-parse', '--is-inside-work-tree'], $this->path);

        $inside->run();

        if ($ignored->isSuccessful() || ! $inside->isSuccessful()) {
            throw new RuntimeException("{$this->name} has no Git, so its changed files cannot be found. Run git init in {$this->path} and commit once.");
        }

        $known = new Process(['git', 'rev-parse', '--verify', '--quiet', "{$commit}^{commit}"], $this->path);

        $known->run();

        if (! $known->isSuccessful()) {
            throw new RuntimeException("The Git of {$this->name} has no commit {$commit}, so its changed files cannot be found. Commit once, or name another commit.");
        }

        $tracked = $this->git(['diff', '--relative', '--no-renames', '--name-only', '-z', $commit, '--', '.']);
        $untracked = $this->git(['ls-files', '--others', '--exclude-standard', '-z', '--', '.']);

        return array_values(array_unique(array_filter([...$tracked, ...$untracked])));
    }

    /**
     * The full paths of those of its relative paths that are files of its own.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public function existing(array $names): array
    {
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
     * The names of its domains as their classes spell them: one, or each folder under domain/.
     *
     * @return list<string>
     */
    public function domains(): array
    {
        if (! $this->holdsSeveral()) {
            return [basename(str_replace('\\', '/', $this->namespace))];
        }

        $folders = glob("{$this->path}/domain/*/src", GLOB_ONLYDIR) ?: [];

        return array_map(static fn (string $folder): string => basename(dirname($folder)), $folders);
    }

    /**
     * The folder of the classes of each namespace: src/, and that of each domain of an extension of several.
     *
     * @return array<string, string>
     */
    public function sourceFolders(): array
    {
        $folders = [$this->namespace => "{$this->path}/src"];

        if ($this->holdsSeveral()) {
            foreach ($this->domains() as $domain) {
                $folders["{$this->namespace}{$domain}\\"] = "{$this->path}/domain/{$domain}/src";
            }
        }

        return $folders;
    }

    /**
     * The folder of the tests of each domain, by their namespace.
     *
     * @return array<string, string>
     */
    public function testFolders(): array
    {
        if (! $this->holdsSeveral()) {
            return ["{$this->namespace}Tests\\" => "{$this->path}/tests"];
        }

        $folders = [];

        foreach ($this->domains() as $domain) {
            $folders["{$this->namespace}{$domain}\\Tests\\"] = "{$this->path}/domain/{$domain}/tests";
        }

        return $folders;
    }

    /**
     * Makes the declared source and test namespaces resolve through the working copy.
     */
    public function registerAutoload(): void
    {
        // A loader of its own goes first: Composer's class map may hold the same classes from another folder.
        $loader = new ClassLoader();

        foreach ([...$this->sourceFolders(), ...$this->testFolders()] as $namespace => $folder) {
            $loader->addPsr4($namespace, $folder);
        }

        $loader->register(prepend: true);
    }

    /**
     * Whether it is an extension of several domains.
     */
    private function holdsSeveral(): bool
    {
        return DomainFolder::isListedOfExtension($this->namespace);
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
     * The relative path of each of its modules from the frontend source folder, one for each domain.
     *
     * @return list<string>
     */
    public function typeModules(): array
    {
        $first = $this->holdsSeveral() ? ExtensionRoot::of($this->namespace)->name : '';

        return array_map(
            static fn (string $domain): string => 'generated/types/'.strtolower($first.$domain),
            $this->domains(),
        );
    }

    /**
     * The package's refactor tree, with optional paths relative to its Composer manifest.
     *
     * @param  list<string>  $only
     * @return CodebaseTree
     */
    public function tree(array $only = []): CodebaseTree
    {
        return CodebaseTree::ofPackage($this->path, $only);
    }

    /**
     * The extension in the folder, under the name its composer.json gives.
     */
    public static function at(string $root, string $folder): self
    {
        $manifest = $folder.'/composer.json';

        if (! is_file($manifest)) {
            throw new RuntimeException("There is no composer.json in {$folder}.");
        }

        $name = json_decode((string) file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR)['name'] ?? '';

        return self::named($root, (string) $name, $folder);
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
