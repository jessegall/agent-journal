<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Illuminate\Support\Str;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\FrontendLayout;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * What the imports of the browser code say about where its files belong. A finding has a kind: "layout" for a file out
 * of place, "boundary" for an import across a domain's boundary, "core-of-one-domain" for a core file only one domain
 * imports, "unimported-page" for a page file no code imports.
 *
 * @extends CodeValidator<array{imports: list<string>}>
 */
final readonly class FrontendImportValidator extends CodeValidator
{
    /**
     * The layout.
     */
    public const string LAYOUT = 'layout';

    /**
     * The boundary.
     */
    public const string BOUNDARY = 'boundary';

    /**
     * The core of one domain.
     */
    public const string CORE_OF_ONE_DOMAIN = 'core-of-one-domain';

    /**
     * The unimported page.
     */
    public const string UNIMPORTED_PAGE = 'unimported-page';

    /**
     * The shell.
     */
    private const string SHELL = 'resources/js';

    /**
     * The left out.
     */
    private const array LEFT_OUT = [
        'generated',
        'actions',
        'routes',
        'wayfinder',
    ];

    /**
     * The shared.
     */
    private const array SHARED = [
        '@components',
        '@layouts',
        '@shared',
    ];

    /**
     * The generated routes, named by route name rather than by owner, which any page may link to.
     */
    private const string ROUTES = 'routes';

    /**
     * The generated types of core, which every domain builds on.
     */
    private const string CORE = 'core';

    // ----------[ Rule ]----------

    /**
     * @param  string|null  $project  the folder the files' paths start from, the project when none
     * @param  array<string, string>|null  $owners  each owner's key with its script folder, the domains among the
     *                                              script files when none
     */
    public function __construct(private string|null $project = null, private array|null $owners = null) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'frontend-imports-layout:3:'.hash('sha1', FrontendLayout::IMPORT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
            '*.ts',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path(self::SHELL),
            ...self::pathsMatching(base_path('domain/*/resources/js')),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::isLeftOut($file->path)) {
            return [];
        }

        self::regexMatchAll(FrontendLayout::IMPORT, $file->code, $found);

        return [
            [
                'imports' => array_values(array_unique($found[2])),
            ],
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $imports = $this->importsByFile($facts);
        $owners = $this->ownersOf(array_keys($imports));
        $importers = self::importersOf($imports, $owners);
        $roots = array_values($owners);

        return [
            ...self::layoutFindings(array_keys($imports), $importers, $roots),
            ...self::boundaryFindings($imports, $owners),
            ...self::coreFindings($importers),
            ...self::unimportedPageFindings(array_keys($imports), $importers, $roots),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Keep each script file where the layout puts it, import only across a domain\'s exports, and move a '
            .'core file that one domain alone imports into that domain.';
    }

    /**
     * The findings of one kind.
     *
     * @param  list<array{kind: string, file: string, text: string, domain: string}>  $findings
     * @param  string  $type
     * @return list<array{kind: string, file: string, text: string, domain: string}>
     */
    public static function ofType(array $findings, string $type): array
    {
        return array_values(array_filter($findings, fn (array $finding) => $finding['kind'] === $type));
    }

    /**
     * A file inside a folder of generated code, wayfinder routes or actions.
     */
    private static function isLeftOut(string $path): bool
    {
        $normal = str_replace('\\', '/', $path);
        $start = strrpos($normal, self::SHELL.'/');
        $inside = $start === false ? $normal : substr($normal, $start + strlen(self::SHELL) + 1);
        $folders = array_slice(explode('/', $inside), 0, -1);

        return array_intersect($folders, self::LEFT_OUT) !== [];
    }

    /**
     * Each domain among the script files, by its name in kebab case, with its script folder; the owners given when set.
     *
     * @param  list<string>  $files  paths from the project
     * @return array<string, string>
     */
    private function ownersOf(array $files): array
    {
        if ($this->owners !== null) {
            return $this->owners;
        }

        $owners = [];

        foreach ($files as $file) {
            if (preg_match('#^(domain/(?:Core/)?([^/]+))/resources/js/#', $file, $match) === 1) {
                $owners[Str::kebab($match[2])] = "{$match[1]}/resources/js";
            }
        }

        return $owners;
    }

    /**
     * Each script file's imports, by its path from the project.
     *
     * @param  array<string, list<array{imports: list<string>}>>  $facts
     * @return array<string, list<string>>
     */
    private function importsByFile(array $facts): array
    {
        $prefix = ($this->project ?? base_path()).'/';
        $imports = [];

        foreach ($facts as $path => $fileFacts) {
            if ($fileFacts === []) {
                continue;
            }

            $relative = str_starts_with($path, $prefix) ? substr($path, strlen($prefix)) : $path;

            $imports[$relative] = $fileFacts[0]['imports'];
        }

        ksort($imports);

        return $imports;
    }

    /**
     * Each imported file with the files that import it.
     *
     * @param  array<string, list<string>>  $imports
     * @param  array<string, string>  $owners
     * @return array<string, list<string>>
     */
    private static function importersOf(array $imports, array $owners): array
    {
        $aliases = self::aliasesOf($owners);
        $importers = [];

        foreach ($imports as $file => $specifiers) {
            foreach ($specifiers as $specifier) {
                $target = self::resolved($file, $specifier, $imports, $aliases);

                if ($target !== null) {
                    $importers[$target][] = $file;
                }
            }
        }

        return $importers;
    }

    /**
     * Each import alias with the folder it stands for, longest alias first.
     *
     * @param  array<string, string>  $owners
     * @return array<string, string>
     */
    private static function aliasesOf(array $owners): array
    {
        $aliases = ['@/' => self::SHELL.'/'];

        foreach ([
            'components',
            'layouts',
            'shared',
        ] as $folder) {
            $aliases["@{$folder}/"] = self::SHELL.'/'.$folder.'/';
        }

        foreach ($owners as $key => $folder) {
            $aliases["@domain/{$key}/"] = $folder.'/';
        }

        uksort($aliases, fn (string $one, string $other) => strlen($other) <=> strlen($one));

        return $aliases;
    }

    /**
     * The file an import names, through a relative path or an alias; null for a package or a missing file.
     *
     * @param  string  $file
     * @param  string  $specifier
     * @param  array<string, list<string>>  $imports
     * @param  array<string, string>  $aliases
     * @return string|null
     */
    private static function resolved(string $file, string $specifier, array $imports, array $aliases): string|null
    {
        $base = str_starts_with($specifier, '.')
            ? FrontendLayout::joined(dirname($file), $specifier)
            : self::unaliased($specifier, $aliases);

        foreach ($base === null ? [] : [
            $base,
            "{$base}.ts",
            "{$base}.vue",
            "{$base}/index.ts",
        ] as $candidate) {
            if (isset($imports[$candidate])) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  string  $specifier
     * @param  array<string, string>  $aliases
     * @return string|null
     */
    private static function unaliased(string $specifier, array $aliases): string|null
    {
        foreach ($aliases as $alias => $folder) {
            if (str_starts_with($specifier, $alias)) {
                return $folder.substr($specifier, strlen($alias));
            }
        }

        return null;
    }

    /**
     * The owner's script folder the file sits in, the longest that holds it, or the shell's root.
     *
     * @param  string  $file
     * @param  list<string>  $roots
     * @return string
     */
    private static function rootOf(string $file, array $roots): string
    {
        $holding = array_filter($roots, fn (string $root) => str_starts_with($file, $root.'/'));

        usort($holding, fn (string $one, string $other) => strlen($other) <=> strlen($one));

        return $holding[0] ?? self::SHELL;
    }

    /**
     * The file's path inside its root.
     *
     * @param  string  $file
     * @param  list<string>  $roots
     * @return string
     */
    private static function locationOf(string $file, array $roots): string
    {
        return substr($file, strlen(self::rootOf($file, $roots)) + 1);
    }

    /**
     * The page folder a file sits in, pages/<page>/ of its root; null outside every page.
     *
     * @param  string  $file
     * @param  list<string>  $roots
     * @return string|null
     */
    private static function pageOf(string $file, array $roots): string|null
    {
        $matched = self::regexMatch('#^pages/[^/]+/#', self::locationOf($file, $roots), $page);

        if ($matched === 1) {
            return self::rootOf($file, $roots).'/'.$page[0];
        }

        return null;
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
     * @param  string  $importer
     * @return bool
     */
    private static function isCode(string $importer): bool
    {
        return ! str_ends_with($importer, '.test.ts');
    }

    /**
     * @param  string  $type
     * @param  string  $file
     * @param  string  $text
     * @param  string  $domain
     * @return array{kind: string, file: string, text: string, domain: string}
     */
    private static function findingOf(string $type, string $file, string $text, string $domain = ''): array
    {
        return [
            'kind' => $type,
            'file' => $file,
            'text' => $text,
            'domain' => $domain,
        ];
    }

    /**
     * A Vue file out of place, a partial imported from outside its page, and a shared component that one page alone
     * imports. A test may import any component it tests.
     *
     * @param  list<string>  $files
     * @param  array<string, list<string>>  $importers
     * @param  list<string>  $roots
     * @return list<array{kind: string, file: string, text: string, domain: string}>
     */
    private static function layoutFindings(array $files, array $importers, array $roots): array
    {
        $findings = [];

        foreach ($files as $file) {
            $location = self::locationOf($file, $roots);

            if (str_starts_with($location, 'library/') || str_starts_with($location, 'components/library/')) {
                $findings[] = self::findingOf(
                    self::LAYOUT,
                    $file,
                    "{$file} belongs in a component type folder or in shared/",
                );

                continue;
            }

            if (! str_ends_with($file, '.vue')) {
                continue;
            }

            $placed = '#^(layouts|panels|components/[^/]+|pages/[^/]+(/partials)?)/[^/]+\.vue$#';

            if (self::regexMatch($placed, $location) !== 1) {
                $findings[] = self::findingOf(
                    self::LAYOUT,
                    $file,
                    "{$file} is outside layouts/, panels/, components/<component>/, pages/<page>/ and "
                        .'pages/<page>/partials/',
                );

                continue;
            }

            array_push($findings, ...self::importFindings($file, $location, $importers[$file] ?? [], $roots));
        }

        return $findings;
    }

    /**
     * @param  string  $file
     * @param  string  $location
     * @param  list<string>  $importers
     * @param  list<string>  $roots
     * @return list<array{kind: string, file: string, text: string, domain: string}>
     */
    private static function importFindings(string $file, string $location, array $importers, array $roots): array
    {
        $isPartial = self::regexMatch('#^pages/[^/]+/partials/#', $location) === 1;
        $isShared = str_starts_with($location, 'components/');
        $codeImporters = array_filter($importers, self::isCode(...));

        if ($isPartial) {
            $page = self::rootOf($file, $roots).'/'.dirname($location, 2).'/';
            $outsiders = array_filter($codeImporters, fn (string $importer) => ! str_starts_with($importer, $page));

            return array_values(array_map(
                fn (string $importer) => self::findingOf(
                    self::LAYOUT,
                    $importer,
                    "{$importer} imports the partial {$file} of another page",
                ),
                $outsiders,
            ));
        }

        $pages = array_unique(array_map(self::pageOf(?, $roots), $codeImporters));
        $isUsedByOnePage = $isShared && count($pages) === 1 && current($pages) !== null;

        if (! $isUsedByOnePage) {
            return [];
        }

        return [
            self::findingOf(
                self::LAYOUT,
                $file,
                "{$file} is used by ".current($pages).' alone: make it a partial of that page',
            ),
        ];
    }

    /**
     * Every refused import, as "<file>: <import>: <why>".
     *
     * @param  array<string, list<string>>  $imports
     * @param  array<string, string>  $owners
     * @return list<array{kind: string, file: string, text: string, domain: string}>
     */
    private static function boundaryFindings(array $imports, array $owners): array
    {
        $findings = [];

        foreach ($imports as $file => $specifiers) {
            $owner = self::ownerOf($file, $owners);

            foreach ($specifiers as $specifier) {
                $refusal = self::isDomain($owner, $owners)
                    ? self::domainRefusal($owner, $file, $specifier, $owners)
                    : self::coreRefusal($specifier, $owners);

                if ($refusal !== null) {
                    $findings[] = self::findingOf(self::BOUNDARY, $file, "{$file}: {$specifier}: {$refusal}");
                }
            }
        }

        usort($findings, fn (array $one, array $other) => strcmp($one['text'], $other['text']));

        return $findings;
    }

    /**
     * @param  string  $owner
     * @param  string  $file
     * @param  string  $specifier
     * @param  array<string, string>  $owners
     * @return string|null
     */
    private static function domainRefusal(string $owner, string $file, string $specifier, array $owners): string|null
    {
        $pieces = explode('/', $specifier);
        $first = $pieces[0];
        $second = $pieces[1] ?? '';
        $third = $pieces[2] ?? '';
        $isLocalOrExported = $second === $owner || $third === 'exports';

        return match (true) {
            str_starts_with($specifier, '.') => self::leavesFolder($owner, $file, $specifier, $owners),
            $first === '@domain' => $isLocalOrExported ? null : "another domain's files (@domain/{$second})",
            $first === '@generated' => $second === self::ROUTES || in_array($third, [$owner, self::CORE], true)
                ? null
                : "another owner's generated {$second}",
            in_array($first, self::SHARED, true) => in_array('..', $pieces, true)
                ? 'a shared import leaves its folder'
                : null,
            $first === '@' => 'the shell (@/) is not a domain\'s to import',
            str_starts_with($specifier, '/') => 'an absolute path',
            default => null,
        };
    }

    /**
     * @param  string  $specifier
     * @param  array<string, string>  $owners
     * @return string|null
     */
    private static function coreRefusal(string $specifier, array $owners): string|null
    {
        $pieces = explode('/', $specifier);
        $first = $pieces[0];
        $second = $pieces[1] ?? '';
        $third = $pieces[2] ?? '';
        $leansOnDomain = $first === '@domain' && $third !== 'exports';
        $readsDomainOutput = $first === '@generated' && self::isDomain($third, $owners);

        return match (true) {
            $leansOnDomain => "core reaches into a domain's files (@domain/{$second}); use its exports folder",
            $readsDomainOutput => "core reads a domain's generated {$second} (@generated/{$second}/{$third})",
            default => null,
        };
    }

    /**
     * @param  string  $owner
     * @param  string  $file
     * @param  string  $specifier
     * @param  array<string, string>  $owners
     * @return string|null
     */
    private static function leavesFolder(string $owner, string $file, string $specifier, array $owners): string|null
    {
        $target = FrontendLayout::joined(dirname($file), $specifier);

        if (str_starts_with($target.'/', $owners[$owner].'/')) {
            return null;
        }

        return 'a relative path leaves the domain';
    }

    /**
     * @param  string  $owner
     * @param  array<string, string>  $owners
     * @return bool
     */
    private static function isDomain(string $owner, array $owners): bool
    {
        return str_starts_with($owners[$owner] ?? self::SHELL, 'domain/');
    }

    /**
     * The owner whose folder holds the file, the deepest first; the shell holds the rest of resources/js.
     *
     * @param  string  $file
     * @param  array<string, string>  $owners
     * @return string
     */
    private static function ownerOf(string $file, array $owners): string
    {
        $owner = 'web';
        $depth = 0;

        foreach ($owners as $key => $folder) {
            $isDeeper = str_starts_with($file, $folder.'/') && strlen($folder) > $depth;

            if ($isDeeper) {
                $owner = $key;
                $depth = strlen($folder);
            }
        }

        return $owner;
    }

    /**
     * Every core file that only one domain imports, with that domain.
     *
     * @param  array<string, list<string>>  $importers
     * @return list<array{kind: string, file: string, text: string, domain: string}>
     */
    private static function coreFindings(array $importers): array
    {
        ksort($importers);

        $findings = [];

        foreach ($importers as $target => $files) {
            $domain = str_starts_with($target, self::SHELL.'/') ? self::soleDomainOf($files) : null;

            if ($domain !== null) {
                $findings[] = self::findingOf(
                    self::CORE_OF_ONE_DOMAIN,
                    $target,
                    "{$target} is imported only by the domain {$domain}: move it there",
                    $domain,
                );
            }
        }

        return $findings;
    }

    /**
     * The one domain that imports a file, when no core code does.
     *
     * @param  list<string>  $importers
     * @return string|null
     */
    private static function soleDomainOf(array $importers): string|null
    {
        $domains = [];

        foreach (array_filter($importers, self::isProductionSource(...)) as $file) {
            if (! str_starts_with($file, 'domain/')) {
                return null;
            }

            $domains[explode('/', $file)[1]] = true;
        }

        if (count($domains) === 1) {
            return array_key_first($domains);
        }

        return null;
    }

    /**
     * Every Vue file of a page folder, its partials left out, that no code other than a test imports. The files a
     * controller or a page object renders are known only to the running application and are taken off by the test.
     *
     * @param  list<string>  $files
     * @param  array<string, list<string>>  $importers
     * @param  list<string>  $roots
     * @return list<array{kind: string, file: string, text: string, domain: string}>
     */
    private static function unimportedPageFindings(array $files, array $importers, array $roots): array
    {
        $findings = [];

        foreach ($files as $file) {
            $location = self::locationOf($file, $roots);
            $isVue = str_ends_with($file, '.vue');
            $isPageFile = $isVue && self::regexMatch('#^pages/[^/]+/[^/]+\.vue$#', $location) === 1;
            $codeImporters = array_filter($importers[$file] ?? [], self::isCode(...));

            if ($isPageFile && $codeImporters === []) {
                $findings[] = self::findingOf(
                    self::UNIMPORTED_PAGE,
                    $file,
                    "{$file} is no page a controller renders, and no code imports it",
                );
            }
        }

        return $findings;
    }

    // ----------[ Tests ]----------

    /**
     * The browser code keeps the domain boundary: a domain imports only its own files, other domains' exports and the
     * shared folders, and core imports no domain's files or generated types.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('core use keeps a file in core and a domain only import is reported', ['tests/Fixtures/CoreCodeOfOneDomain'], [[
                        'kind' => 'core-of-one-domain',
                        'file' => 'resources/js/shared/onlyImported.ts',
                        'text' => 'resources/js/shared/onlyImported.ts is imported only by the domain Importer: move it there',
                        'domain' => 'Importer',
                    ]], configuredValidator: new FrontendImportValidator(base_path('tests/Fixtures/CoreCodeOfOneDomain'), ['importer' => 'domain/Importer/resources/js'])),
                    new FixtureCase('reaching into a domain and reading its output are refused', ['tests/Fixtures/FrontendBoundary'], [
                        [
                            'kind' => 'layout',
                            'file' => 'domain/ImportedDomain/resources/js/PrivatePanel.vue',
                            'text' => 'domain/ImportedDomain/resources/js/PrivatePanel.vue is outside layouts/, panels/, components/<component>/, pages/<page>/ and pages/<page>/partials/',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'layout',
                            'file' => 'domain/ImportingDomain/resources/js/pages/ImportPage.vue',
                            'text' => 'domain/ImportingDomain/resources/js/pages/ImportPage.vue is outside layouts/, panels/, components/<component>/, pages/<page>/ and pages/<page>/partials/',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'layout',
                            'file' => 'resources/js/pages/Home.vue',
                            'text' => 'resources/js/pages/Home.vue is outside layouts/, panels/, components/<component>/, pages/<page>/ and pages/<page>/partials/',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'boundary',
                            'file' => 'domain/ImportingDomain/resources/js/pages/ImportPage.vue',
                            'text' => 'domain/ImportingDomain/resources/js/pages/ImportPage.vue: ../../../../ImportedDomain/resources/js/PrivatePanel.vue: a relative path leaves the domain',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'boundary',
                            'file' => 'domain/ImportingDomain/resources/js/pages/ImportPage.vue',
                            'text' => 'domain/ImportingDomain/resources/js/pages/ImportPage.vue: @/generated/types/core: the shell (@/) is not a domain\'s to import',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'boundary',
                            'file' => 'domain/ImportingDomain/resources/js/pages/ImportPage.vue',
                            'text' => 'domain/ImportingDomain/resources/js/pages/ImportPage.vue: @domain/imported-domain/pages/PrivatePanel.vue: another domain\'s files (@domain/imported-domain)',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'boundary',
                            'file' => 'resources/js/pages/Home.vue',
                            'text' => 'resources/js/pages/Home.vue: @domain/importing-domain/pages/ImportPage.vue: core reaches into a domain\'s files (@domain/importing-domain); use its exports folder',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'boundary',
                            'file' => 'resources/js/pages/Home.vue',
                            'text' => 'resources/js/pages/Home.vue: @generated/types/importing-domain: core reads a domain\'s generated types (@generated/types/importing-domain)',
                            'domain' => '',
                        ],
                    ], configuredValidator: new FrontendImportValidator(base_path('tests/Fixtures/FrontendBoundary'), [
                        'importing-domain' => 'domain/ImportingDomain/resources/js',
                        'imported-domain' => 'domain/ImportedDomain/resources/js',
                    ])),
                    new FixtureCase('a stray file a partial of another page and a component of one page are caught', ['tests/Fixtures/FrontendLayout'], [
                        [
                            'kind' => 'layout',
                            'file' => 'resources/js/components/lonely/Lonely.vue',
                            'text' => 'resources/js/components/lonely/Lonely.vue is used by resources/js/pages/home/ alone: make it a partial of that page',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'layout',
                            'file' => 'resources/js/library/OldButton.ts',
                            'text' => 'resources/js/library/OldButton.ts belongs in a component type folder or in shared/',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'layout',
                            'file' => 'resources/js/loose/Stray.vue',
                            'text' => 'resources/js/loose/Stray.vue is outside layouts/, panels/, components/<component>/, pages/<page>/ and pages/<page>/partials/',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'layout',
                            'file' => 'resources/js/pages/home/Home.vue',
                            'text' => 'resources/js/pages/home/Home.vue imports the partial resources/js/pages/away/partials/Secret.vue of another page',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'unimported-page',
                            'file' => 'resources/js/pages/away/Away.vue',
                            'text' => 'resources/js/pages/away/Away.vue is no page a controller renders, and no code imports it',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'unimported-page',
                            'file' => 'resources/js/pages/home/Home.vue',
                            'text' => 'resources/js/pages/home/Home.vue is no page a controller renders, and no code imports it',
                            'domain' => '',
                        ],
                    ], configuredValidator: new FrontendImportValidator(base_path('tests/Fixtures/FrontendLayout'), [])),
                    new FixtureCase('an orphan page file is caught and an imported child and a registered file are not', ['tests/Fixtures/PageOwners'], [
                        [
                            'kind' => 'unimported-page',
                            'file' => 'resources/js/pages/sample/Orphan.vue',
                            'text' => 'resources/js/pages/sample/Orphan.vue is no page a controller renders, and no code imports it',
                            'domain' => '',
                        ],
                        [
                            'kind' => 'unimported-page',
                            'file' => 'resources/js/pages/sample/Registered.vue',
                            'text' => 'resources/js/pages/sample/Registered.vue is no page a controller renders, and no code imports it',
                            'domain' => '',
                        ],
                    ], configuredValidator: new FrontendImportValidator(base_path('tests/Fixtures/PageOwners'), [])),
                ];
            }

            #[TimeLimit(seconds: 10, reason: 'It reads every script file of the shell and the domains.')]
            public function test_every_import_of_the_project_keeps_the_domain_boundary(): void
            {
                $found = FrontendImportValidator::ofType(
                    CodeValidatorRegistry::findingsOf(FrontendImportValidator::class),
                    FrontendImportValidator::BOUNDARY,
                );

                $this->assertNoResults(array_column($found, 'text'), 'Import it through an export: ');
            }

            public function test_reaching_into_a_domain_and_reading_its_output_are_refused(): void
            {
                $project = base_path('tests/Fixtures/FrontendBoundary');

                $validator = new FrontendImportValidator($project, [
                    'importing-domain' => 'domain/ImportingDomain/resources/js',
                    'imported-domain' => 'domain/ImportedDomain/resources/js',
                ]);

                $found = FrontendImportValidator::ofType(
                    $validator->validate(CodeValidatorRegistry::findingsByFile($validator, [$project])),
                    FrontendImportValidator::BOUNDARY,
                );

                $imports = array_map(fn (array $fault) => array_slice(explode(': ', $fault['text']), 0, 2), $found);

                $this->assertSame([
                    [
                        'domain/ImportingDomain/resources/js/pages/ImportPage.vue',
                        '../../../../ImportedDomain/resources/js/PrivatePanel.vue',
                    ],
                    [
                        'domain/ImportingDomain/resources/js/pages/ImportPage.vue',
                        '@/generated/types/core',
                    ],
                    [
                        'domain/ImportingDomain/resources/js/pages/ImportPage.vue',
                        '@domain/imported-domain/pages/PrivatePanel.vue',
                    ],
                    [
                        'resources/js/pages/Home.vue',
                        '@domain/importing-domain/pages/ImportPage.vue',
                    ],
                    [
                        'resources/js/pages/Home.vue',
                        '@generated/types/importing-domain',
                    ],
                ], $imports);
            }
        };
    }
}
