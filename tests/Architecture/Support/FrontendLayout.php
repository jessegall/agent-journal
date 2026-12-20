<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Frontend\FrontendGlobScan;
use Tests\Architecture\Validators\Frontend\FrontendImportScan;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Where each Vue file of a script root (the shell's resources/js or an owner's script folder) sits and who imports it:
 * layouts/, components/<component>/, a record's panels/, pages/<page>/ and that page's own pages/<page>/partials/.
 */
final readonly class FrontendLayout
{
    /**
     * The shell.
     */
    private const string SHELL = 'resources/js';

    /**
     * The import.
     */
    public const string IMPORT = '/(?:\bfrom\s+|\bimport\s*\(\s*|\bimport\s+)([\'"])([^\'"\n]+)\1/';

    /**
     * @param  string  $project
     * @param  list<string>  $roots  every owner's script folder, as a path from the project root
     * @param  array<string, string>  $aliases  each import alias with the folder it stands for
     * @param  string  $shell
     */
    public function __construct(
        private string $project,
        private array $roots,
        private array $aliases,
        private string $shell = self::SHELL,
    ) {}

    /**
     * The project's layout, its owners the domains that hold a script folder.
     */
    public static function forProject(string $project): self
    {
        $owners = self::ownersOf($project);
        $aliases = ['@/' => self::SHELL.'/'];

        foreach (['components', 'layouts', 'shared'] as $folder) {
            $aliases["@{$folder}/"] = self::SHELL.'/'.$folder.'/';
        }

        foreach ($owners as $key => $folder) {
            $aliases["@domain/{$key}/"] = $folder.'/';
        }

        return new self($project, array_values($owners), $aliases);
    }

    /**
     * Each domain that holds a script folder, by its name in kebab case, with that folder as a path from the project.
     *
     * @param  string  $project
     * @return array<string, string>
     */
    public static function ownersOf(string $project): array
    {
        $owners = [];
        $folders = DomainFileReader::foldersMatching($project.'/domain/*/'.self::SHELL);

        foreach ($folders as $folder) {
            $name = basename(dirname($folder, 2));

            $owners[Str::kebab($name)] = substr($folder, strlen($project) + 1);
        }

        return $owners;
    }

    /**
     * Every fault of the layout: a Vue file out of place, a partial imported from outside its page, and a shared
     * component that one page alone imports. A test may import any component it tests.
     *
     * @return list<string>
     */
    public function faults(): array
    {
        $files = $this->files();
        $importers = $this->importersOf($files);
        $faults = [];

        foreach ($files as $file) {
            $location = $this->locationOf($file);

            if (str_starts_with($location, 'library/') || str_starts_with($location, 'components/library/')) {
                $faults[] = "{$file} belongs in a component type folder or in shared/";

                continue;
            }

            if (! str_ends_with($file, '.vue')) {
                continue;
            }

            if (preg_match('#^(layouts|panels|components/[^/]+|pages/[^/]+(/partials)?)/[^/]+\.vue$#', $location) !== 1) {
                $faults[] = "{$file} is outside layouts/, panels/, components/<component>/, pages/<page>/ and "
                    .'pages/<page>/partials/';

                continue;
            }

            array_push($faults, ...$this->importFaults($file, $location, $importers[$file] ?? []));
        }

        return $faults;
    }

    /**
     * Every Vue file of a page folder, its partials left out, that is neither registered nor imported by code other
     * than a test: a page file nothing can show.
     *
     * @param  list<string>  $registered  the registered component files, as paths from the project root
     * @return list<string>
     */
    public function unownedPageFiles(array $registered): array
    {
        $files = $this->files();
        $importers = $this->importersOf($files);
        $unowned = [];

        foreach ($files as $file) {
            $isPageFile = str_ends_with($file, '.vue')
                && preg_match('#^pages/[^/]+/[^/]+\.vue$#', $this->locationOf($file)) === 1;

            $codeImporters = array_filter(
                $importers[$file] ?? [],
                fn (string $importer) => ! str_ends_with($importer, '.test.ts'),
            );

            if ($isPageFile && $codeImporters === [] && ! in_array($file, $registered, true)) {
                $unowned[] = "{$file} is no page a controller renders, and no code imports it";
            }
        }

        return $unowned;
    }

    /**
     * @param  string  $file
     * @param  string  $location
     * @param  list<string>  $importers
     * @return list<string>
     */
    private function importFaults(string $file, string $location, array $importers): array
    {
        $isPartial = preg_match('#^pages/[^/]+/partials/#', $location) === 1;
        $isShared = str_starts_with($location, 'components/');
        $codeImporters = array_filter($importers, fn (string $importer) => ! str_ends_with($importer, '.test.ts'));

        if ($isPartial) {
            $page = $this->rootOf($file).'/'.dirname($location, 2).'/';

            return array_values(array_map(
                fn (string $importer) => "{$importer} imports the partial {$file} of another page",
                array_filter($codeImporters, fn (string $importer) => ! str_starts_with($importer, $page)),
            ));
        }

        $pages = array_unique(array_map($this->pageOf(?), $codeImporters));
        $isUsedByOnePage = $isShared && count($pages) === 1 && current($pages) !== null;

        if ($isUsedByOnePage) {
            return ["{$file} is used by ".current($pages).' alone: make it a partial of that page'];
        }

        return [];
    }

    /**
     * The page folder a file sits in, pages/<page>/ of its root; null outside every page.
     */
    private function pageOf(string $file): string|null
    {
        $matched = preg_match('#^pages/[^/]+/#', $this->locationOf($file), $page);

        if ($matched === 1) {
            return $this->rootOf($file).'/'.$page[0];
        }

        return null;
    }

    /**
     * The file's path inside its root.
     */
    private function locationOf(string $file): string
    {
        return substr($file, strlen($this->rootOf($file)) + 1);
    }

    /**
     * The owner's script folder the file sits in, the longest that holds it, or the shell's root.
     */
    private function rootOf(string $file): string
    {
        $holding = array_filter($this->roots, fn (string $root) => str_starts_with($file, $root.'/'));

        usort($holding, fn (string $one, string $other) => strlen($other) <=> strlen($one));

        return $holding[0] ?? $this->shell;
    }

    /**
     * Every script file of the shell and of each root, generated code left out, as paths from the project root.
     *
     * @return list<string>
     */
    private function files(): array
    {
        $folders = array_unique([$this->shell, ...$this->roots]);
        $files = [];

        foreach ($folders as $folder) {
            $finder = Finder::create()->files()->in($this->project.'/'.$folder)->name(['*.vue', '*.ts'])
                ->exclude(['generated', 'actions', 'routes', 'wayfinder']);

            foreach ($finder as $file) {
                $files[] = $folder.'/'.str_replace('\\', '/', $file->getRelativePathname());
            }
        }

        return array_values(array_unique($files));
    }

    /**
     * @return array<string, string> core file to its single importing domain
     */
    public function coreFilesImportedByOneDomain(): array
    {
        $findings = [];

        foreach ($this->importersOf($this->files()) as $target => $importers) {
            if (! str_starts_with($target, $this->shell.'/')) {
                continue;
            }

            $domains = [];

            foreach ($importers as $file) {
                if (! self::isProductionSource($file)) {
                    continue;
                }

                if (! str_starts_with($file, 'domain/')) {
                    continue 2;
                }

                $domains[explode('/', $file)[1]] = true;
            }

            if (count($domains) === 1) {
                $findings[$target] = array_key_first($domains);
            }
        }

        ksort($findings);

        return $findings;
    }

    /**
     * The files no running code uses; a part of the library may wait for its first use, and any other file may not.
     *
     * @param  list<string>  $registered
     * @return list<string>
     */
    public function unimportedFiles(array $registered): array
    {
        $sources = array_values(array_filter($this->files(), self::isProductionSource(...)));
        $imports = $this->importersOf($sources);
        $paths = array_map(fn (string $file) => "{$this->project}/{$file}", $sources);
        $globs = [];
        $findings = [];

        foreach (CodeValidatorRegistry::findingsByFile(FrontendGlobScan::class, $paths) as $path => $patterns) {
            $from = dirname(substr($path, strlen($this->project) + 1));

            foreach ($patterns as $pattern) {
                $globs[] = self::joined($from, $pattern);
            }
        }

        foreach ($sources as $path) {
            $location = $this->locationOf($path);

            $page = str_starts_with($location, 'pages/') && str_ends_with($location, '.vue')
                && ! str_contains($location, '/partials/');

            $isInLibrary = str_starts_with($path, $this->shell.'/components/');
            $entry = $page || $isInLibrary || in_array($path, [$this->shell.'/app.ts', $this->shell.'/ssr.ts'], true);

            if (! $entry && ! isset($imports[$path]) && ! in_array($path, $registered, true)
                && ! array_any($globs, fnmatch(?, $path, FNM_PATHNAME))) {
                $findings[] = $path;
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * @param  string  $path
     * @return bool
     */
    private static function isProductionSource(string $path): bool
    {
        return ! str_ends_with($path, '.test.ts') && ! str_ends_with($path, '.spec.ts')
            && ! str_ends_with($path, '.d.ts') && ! str_ends_with($path, '.fixture.ts')
            && ! str_contains($path, '/testing/');
    }

    /**
     * Each imported file with the files that import it.
     *
     * @param  list<string>  $files
     * @return array<string, list<string>>
     */
    private function importersOf(array $files): array
    {
        $importers = [];

        $paths = array_map(fn (string $file) => $this->project.'/'.$file, $files);

        foreach (CodeValidatorRegistry::findingsByFile(FrontendImportScan::class, $paths) as $path => $specifiers) {
            $file = substr($path, strlen($this->project) + 1);

            foreach ($specifiers as $specifier) {
                $target = $this->resolved($file, $specifier);

                if ($target !== null) {
                    $importers[$target][] = $file;
                }
            }
        }

        return $importers;
    }

    /**
     * The file an import names, through a relative path or an alias; null for a package or a missing file.
     */
    private function resolved(string $file, string $specifier): string|null
    {
        $base = str_starts_with($specifier, '.') ? self::joined(dirname($file), $specifier) : $this->unaliased($specifier);

        foreach ($base === null ? [] : [$base, "{$base}.ts", "{$base}.vue", "{$base}/index.ts"] as $candidate) {
            if (is_file($this->project.'/'.$candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  string  $specifier
     * @return string|null
     */
    private function unaliased(string $specifier): string|null
    {
        $aliases = array_keys($this->aliases);

        usort($aliases, fn (string $one, string $other) => strlen($other) <=> strlen($one));

        foreach ($aliases as $alias) {
            if (str_starts_with($specifier, $alias)) {
                return $this->aliases[$alias].substr($specifier, strlen($alias));
            }
        }

        return null;
    }

    /**
     * A relative path joined to a folder, with its . and .. parts worked out.
     */
    public static function joined(string $folder, string $relative): string
    {
        $pieces = [];

        foreach (explode('/', $folder.'/'.$relative) as $piece) {
            match ($piece) {
                '', '.' => null,
                '..' => array_pop($pieces),
                default => $pieces[] = $piece,
            };
        }

        return implode('/', $pieces);
    }
}
