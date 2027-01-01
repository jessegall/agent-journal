<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\Support\ScanCache\Exceptions\FolderMissing;

/**
 * The PHP files of a set of folders, and every name they use.
 */
final class DomainFileReader
{
    /**
     * The extension folder named by the current development command.
     *
     * @var list<string>
     */
    private static array $extensionFolders = [];

    private static string $extensionNamespace = '';

    /**
     * Supplies a package's folders to rules that normally ask for the corresponding folders of a domain.
     *
     * @template TResult
     *
     * @param  string  $folder
     * @param  \Closure(): TResult  $work
     * @param  string  $namespace
     * @return TResult
     */
    public static function inExtension(string $folder, \Closure $work, string $namespace = ''): mixed
    {
        $previous = self::$extensionFolders;
        $previousNamespace = self::$extensionNamespace;

        self::$extensionFolders = [$folder];
        self::$extensionNamespace = $namespace;

        try {
            return $work();
        } finally {
            self::$extensionFolders = $previous;
            self::$extensionNamespace = $previousNamespace;
        }
    }

    /**
     * All files in the chosen package, with its own dependencies and links left out.
     *
     * @param  string  $folder
     * @return list<string>
     */
    public static function extensionFiles(string $folder): array
    {
        $files = array_map(static fn (SplFileInfo $file): string => $file->getPathname(), self::walked($folder, $folder));

        sort($files);

        return $files;
    }

    /**
     * Whether a file lies in the extension currently being judged.
     */
    public static function isCheckedExtensionFile(string $file): bool
    {
        return array_any(self::$extensionFolders, static fn (string $folder): bool => str_starts_with($file, $folder.'/'));
    }

    /**
     * The extension folder that owns the file in the current package check.
     */
    public static function extensionFolderOf(string $file): string
    {
        return array_find(self::$extensionFolders, static fn (string $folder): bool => str_starts_with($file, $folder.'/')) ?? '';
    }

    /**
     * The path from the folder of the extension that owns the file, else from the folder of the project.
     */
    public static function pathInOwner(string $file): string
    {
        $owner = self::extensionFolderOf($file);

        return substr($file, strlen($owner === '' ? base_path() : $owner) + 1);
    }

    /**
     * The namespace the extension owns when the current check names this file.
     */
    public static function extensionNamespaceOf(string $file): string
    {
        if (self::$extensionNamespace === '') {
            return '';
        }

        $absolute = str_starts_with($file, '/') ? $file : base_path($file);

        if (self::isCheckedExtensionFile($absolute)) {
            return self::$extensionNamespace;
        }

        return '';
    }

    /**
     * The part of a path that reads every domain folder.
     */
    private const string DOMAINS = '/domain/*';

    /**
     * The same part reading the core domains instead.
     */
    private const string CORE_DOMAINS = '/domain/Core/*';

    /**
     * The folder of the core domains, which is no domain itself.
     */
    private const string CORE_FOLDER = '/domain/Core';

    /**
     * The project's folders no walk enters: other checkouts, git's own, the libraries and the private storage.
     */
    private const array CLOSED_FOLDERS = [
        '.journal/worktrees',
        '.git',
        '.idea',
        '.vscode',
        '.fleet',
        'vendor',
        'node_modules',
        'storage/app/private',
    ];

    /**
     * The code folder of every domain, domain/<Name>/src; a domain's tests beside it are not domain code.
     *
     * @return list<string>
     */
    public static function domainCode(): array
    {
        return self::domainFolders('src');
    }

    /**
     * The folder of that path inside every domain that has one, such as domain/<Name>/tests for tests.
     *
     * @param  string  $inside
     * @return list<string>
     */
    public static function domainFolders(string $inside): array
    {
        return self::foldersMatching(self::projectPath("domain/*/{$inside}"));
    }

    /**
     * The files and folders the pattern matches, in name order.
     *
     * @param  string  $pattern
     * @return list<string>
     */
    public static function pathsMatching(string $pattern): array
    {
        return self::globbed($pattern, 0);
    }

    /**
     * The folders the pattern matches, in name order.
     *
     * @param  string  $pattern
     * @return list<string>
     */
    public static function foldersMatching(string $pattern): array
    {
        return self::globbed($pattern, GLOB_ONLYDIR);
    }

    /**
     * The folder under domain/ a project-relative path lies in: <Name>, or Core/<Name> for a core domain; empty for a
     * path outside the domains.
     */
    public static function domainFolderOf(string $relative): string
    {
        $pieces = explode('/', $relative);

        if ($pieces[0] !== 'domain') {
            return '';
        }

        if (($pieces[1] ?? '') === 'Core') {
            return 'Core/'.($pieces[2] ?? '');
        }

        return $pieces[1] ?? '';
    }

    /**
     * What the pattern matches, with the core domains under domain/Core read wherever the pattern reads the domains
     * under domain/*, and the core folder itself never taken for a domain.
     *
     * @param  string  $pattern
     * @param  int  $flags
     * @return list<string>
     */
    private static function globbed(string $pattern, int $flags): array
    {
        $patterns = str_contains($pattern, self::DOMAINS) ? [
            $pattern,
            str_replace(self::DOMAINS, self::CORE_DOMAINS, $pattern),
        ] : [$pattern];

        if (self::$extensionFolders !== [] && str_starts_with($pattern, base_path().self::DOMAINS)) {
            $tail = substr($pattern, strlen(base_path().self::DOMAINS));

            foreach (self::$extensionFolders as $folder) {
                $patterns[] = $folder.$tail;
                // The domains of an extension of several stand one level further in.
                $patterns[] = $folder.self::DOMAINS.$tail;
            }
        }

        $paths = array_merge(...array_map(static fn (string $each): array => glob($each, $flags) ?: [], $patterns));

        $kept = array_values(
            array_filter($paths, static fn (string $path): bool => ! str_ends_with($path, self::CORE_FOLDER)),
        );

        if ($kept === [] && self::isInProject($pattern)) {
            throw FolderMissing::at($pattern);
        }

        sort($kept);

        return $kept;
    }

    /**
     * The folders among the paths, files left out. A path that does not exist is refused: a rule that names it would judge
     * nothing.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    private static function foldersAmong(array $paths): array
    {
        foreach ($paths as $path) {
            if (! file_exists($path)) {
                throw FolderMissing::at($path);
            }
        }

        return array_values(array_filter($paths, is_dir(...)));
    }

    /**
     * The path of something in the project, also for a test that runs without the application.
     */
    private static function projectPath(string $inside = ''): string
    {
        return rtrim(dirname(__DIR__, 3)."/{$inside}", '/');
    }

    /**
     * Whether the pattern reads the project's own files: not a library, a fixture or a project a tool made for its tests.
     */
    private static function isInProject(string $pattern): bool
    {
        return str_starts_with($pattern, self::projectPath())
            && ! str_starts_with($pattern, self::projectPath('tests/Fixtures'))
            && ! str_starts_with($pattern, self::projectPath('vendor'));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function in(array $folders): array
    {
        $files = array_merge(...array_map(self::allIn(...), self::foldersAmong($folders)));
        $files = array_filter($files, self::isHandWrittenPhp(...));

        sort($files);

        return $files;
    }

    /**
     * The files under the folders whose base name matches one of the patterns, such as *.sh or Dockerfile; PHP is
     * read through in(), which leaves out the generated relation API.
     *
     * @param  list<string>  $folders
     * @param  non-empty-list<string>  $patterns
     * @return list<string>
     */
    public static function matching(array $folders, array $patterns): array
    {
        if ($patterns === ['*.php']) {
            return self::in($folders);
        }

        $files = array_merge(...array_map(self::allIn(...), self::foldersAmong($folders)));

        return self::namedLikeAny($files, $patterns);
    }

    /**
     * The files whose base name matches one of the patterns; of the PHP files alone, those written by hand.
     *
     * @param  list<string>  $files
     * @param  non-empty-list<string>  $patterns
     * @return list<string>
     */
    public static function namedLikeAny(array $files, array $patterns): array
    {
        if ($patterns === ['*.php']) {
            return array_values(array_filter($files, self::isHandWrittenPhp(...)));
        }

        return array_values(array_filter($files, self::isNamedLike(?, $patterns)));
    }

    /**
     * @param  string  $file
     * @param  list<string>  $patterns
     * @return bool
     */
    private static function isNamedLike(string $file, array $patterns): bool
    {
        $name = basename($file);

        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The relation API files under the folders, which php tools/refactor relation-api writes.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function generatedIn(array $folders): array
    {
        $files = array_merge(...array_map(self::allIn(...), self::foldersAmong($folders)));

        return array_values(array_filter($files, self::isGeneratedPhp(...)));
    }

    /**
     * @param  string  $file
     * @return bool
     */
    private static function isGeneratedPhp(string $file): bool
    {
        return pathinfo($file, PATHINFO_EXTENSION) === 'php' && str_contains($file, '/Models/Concerns/Api/');
    }

    /**
     * Whether the file is PHP written by hand: the relation API that tools/refactoring/relation-traits.php writes into
     * Models/Concerns/Api is left to PHPStan alone.
     */
    public static function isHandWrittenPhp(string $file): bool
    {
        return str_ends_with($file, '.php') && ! str_contains($file, '/Models/Concerns/Api/');
    }

    /**
     * Every file of a folder, whatever its extension.
     *
     * @param  string  $folder
     * @return list<string>
     */
    public static function allIn(string $folder): array
    {
        $files = array_map(fn (SplFileInfo $file) => $file->getPathname(), self::filesUnder($folder));

        sort($files);

        return $files;
    }

    /**
     * Every file under a folder, at any depth, as the file system describes it: inside the project, links are never
     * entered or listed and the closed folders are left out, a closed folder asked for itself too.
     *
     * @param  string  $folder
     * @return list<SplFileInfo>
     */
    public static function filesUnder(string $folder): array
    {
        foreach (self::$extensionFolders as $extension) {
            if ($folder === $extension || str_starts_with($folder, $extension.'/')) {
                return self::walked($extension, $folder);
            }
        }

        $root = self::projectPath();
        $isInProject = $folder === $root || str_starts_with($folder, $root.'/');

        if (! $isInProject) {
            return self::unwalked($folder);
        }

        $relative = ltrim(substr($folder, strlen($root)), '/');

        if (self::isClosed($relative)) {
            return [];
        }

        return self::walked($root, $folder);
    }

    /**
     * Whether the path, relative to the project, lies in a closed folder.
     */
    private static function isClosed(string $relative): bool
    {
        foreach (self::CLOSED_FOLDERS as $closed) {
            if ($relative === $closed || str_starts_with($relative, $closed.'/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * The files under a folder of the project, leaving out links and the closed folders.
     *
     * @param  string  $root
     * @param  string  $folder
     * @return list<SplFileInfo>
     */
    private static function walked(string $root, string $folder): array
    {
        $subfolder = new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS);

        $open = new RecursiveCallbackFilterIterator($subfolder, static function (SplFileInfo $entry) use ($root): bool {
            $relative = substr($entry->getPathname(), strlen($root) + 1);

            return ! $entry->isLink() && ! self::isClosed($relative);
        });

        $files = [];

        foreach (new RecursiveIteratorIterator($open) as $entry) {
            if ($entry instanceof SplFileInfo && $entry->isFile()) {
                $files[] = $entry;
            }
        }

        return $files;
    }

    /**
     * The files under a folder outside every root folder, such as a test's temporary copy, links left out.
     *
     * @param  string  $folder
     * @return list<SplFileInfo>
     */
    private static function unwalked(string $folder): array
    {
        $files = [];

        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($folder, RecursiveDirectoryIterator::SKIP_DOTS),
        ) as $entry) {
            if ($entry instanceof SplFileInfo && $entry->isFile() && ! $entry->isLink()) {
                $files[] = $entry;
            }
        }

        return $files;
    }
}
