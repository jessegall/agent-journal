<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\ScanCache\DependentFileScan;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every partial selection of the frontend matched to the backend read it lands on: a selection that builds more than
 * it asks for is a finding at its line, with the PHP file and line that builds it. A selection the scan cannot follow
 * is reported apart from the four faults, never passed.
 *
 * @implements DependentFileScan<string>
 */
final class PageSelectionScan implements DependentFileScan
{
    public const string UNKNOWN_KEY = 'unknown key';

    public const string DOTTED_OBJECT = 'dotted selection builds its whole root';

    public const string SIBLING_READ = 'selected resolver also builds a sibling';

    public const string WHOLE_TREE = 'selected resolver builds fields the selection never reads';

    public const string EXCESS_SELECTION = 'selection loads a prop no file of its pages reads';

    public const string UNRESOLVED = 'unresolved selection';

    /** The page a file the app shell mounts reads on: every one. */
    private const string EVERY_PAGE = '*';

    private const string SCANNER = 'tools/refactoring/page-selections.ts';

    private const string ANALYSIS = 'tools/refactoring/pageSelections.ts';

    /** Live registrations: a key they name must be declared, but they build nothing on their own. */
    private const array READ_TRIGGERS = ['useProp'];

    private PageDeclarationIndex $index;

    /**
     * @var array<string, array{
     *     selections: list<array<string, mixed>>,
     *     unresolved: list<array<string, mixed>>,
     *     provided: list<array{key: string, keys: list<string>, keyFamilies: list<string>, pages: list<string>}>,
     *     reads: array<string, list<string>>,
     *     pages: list<string>,
     * }>
     */
    private array $frontend;

    /** @var array<string, list<string>> */
    private array $linked = [];

    /** @var array<string, list<string>>|null */
    private array|null $findings = null;

    /** @var array<string, list<array{keys: list<string>, keyFamilies: list<string>, pages: list<string>}>> */
    private array $provided = [];

    /**
     * @param  list<string>  $files  the frontend files judged
     * @param  list<string>  $backend  the PHP files that declare the pages, their resolvers and Data
     */
    public function __construct(private readonly array $files, private readonly array $backend) {}

    /**
     * The frontend sources of core and every domain.
     *
     * @return list<string>
     */
    public static function sources(): array
    {
        $scripts = Finder::create()->files()
            ->in([resource_path('js'), ...DomainFileReader::domainFolders('resources/js')])
            ->name(['*.ts', '*.vue'])
            ->notName(['*.test.ts', '*.spec.ts', '*.d.ts'])
            ->exclude(['generated', 'routes', 'actions', 'wayfinder', 'testing']);

        return array_map(fn ($script) => $script->getPathname(), iterator_to_array($scripts, false));
    }

    /**
     * The PHP sources of core and every domain.
     *
     * @return list<string>
     */
    public static function backendSources(): array
    {
        $files = Finder::create()->files()->in([app_path(), ...DomainFileReader::domainFolders('src')])->name('*.php');

        return array_map(fn ($file) => $file->getPathname(), iterator_to_array($files, false));
    }

    public function key(): string
    {
        return 'page-selections-2';
    }

    public function dependenciesOf(string $path): array
    {
        $this->collectFindings();

        return [
            base_path(self::SCANNER),
            base_path(self::ANALYSIS),
            ...$this->index->inventory(),
            ...($this->linked[$path] ?? []),
        ];
    }

    public function collect(ParsedFile $file): array
    {
        return $this->collectFindings()[$file->path] ?? [];
    }

    /** @return array<string, list<string>> */
    private function collectFindings(): array
    {
        if ($this->findings !== null) {
            return $this->findings;
        }

        $this->index = new PageDeclarationIndex($this->backend);
        $this->frontend = $this->scanFrontend();
        $readsByPage = $this->readsByPage();
        $this->provided = $this->providedByKey();
        $this->findings = [];

        foreach ($this->files as $path) {
            $this->findings[$path] = $this->findingsOf($path, $readsByPage);
        }

        return $this->findings;
    }

    /**
     * @param  array<string, array<string, true>>  $readsByPage
     * @return list<string>
     */
    private function findingsOf(string $path, array $readsByPage): array
    {
        $report = $this->frontend[self::relative($path)] ?? null;

        if ($report === null) {
            return [];
        }

        $found = [];

        foreach ($report['unresolved'] as $item) {
            $found[] = "{$item['line']}\t".self::UNRESOLVED.": {$item['trigger']}: {$item['reason']}";
        }

        foreach ($report['selections'] as $selection) {
            $found = [...$found, ...$this->selectionFindings($path, $selection, $report['reads'], $readsByPage)];
        }

        return $found;
    }

    /**
     * @param  array<string, mixed>  $selection
     * @param  array<string, list<string>>  $reads
     * @param  array<string, array<string, true>>  $readsByPage
     * @return list<string>
     */
    private function selectionFindings(string $path, array $selection, array $reads, array $readsByPage): array
    {
        $line = $selection['line'];
        $pages = $selection['pages'];
        $found = [];
        [$injectedKeys, $injectedFamilies, $providerPages] = $this->providedTo($selection);
        $declaringPages = array_values(array_unique([...$pages, ...$providerPages]));
        $selection['keys'] = array_values(array_unique([...$selection['keys'], ...$injectedKeys]));
        $selection['keyFamilies'] = array_values(array_unique([...$selection['keyFamilies'], ...$injectedFamilies]));

        foreach ($selection['dataFields'] as $typedField) {
            $written = $this->index->dataFieldAt($typedField);

            if ($written === null) {
                $found[] = "{$line}\t".self::UNKNOWN_KEY.": no server Data field {$typedField} holds prop names";
            }
        }

        foreach ($selection['keyFamilies'] as $family) {
            if ($this->index->familyAt($family) === null) {
                $found[] = "{$line}\t".self::UNKNOWN_KEY.": no panel reader registers the key family {$family}";
            }
        }

        foreach ($selection['keys'] as $key) {
            $root = explode('.', $key)[0];
            $declared = $this->index->rootsNamed($root, $declaringPages);

            if ($declared === []) {
                $found[] = "{$line}\t".self::UNKNOWN_KEY.": no page declares {$root}";

                continue;
            }

            $declaringFiles = array_map(fn (PageRoot $root) => $root->file, $declared);
            $this->linked[$path] = [...($this->linked[$path] ?? []), ...$declaringFiles];

            if (in_array($selection['trigger'], self::READ_TRIGGERS, true)) {
                continue;
            }

            if ($root !== $key) {
                $found[] = "{$line}\t".self::DOTTED_OBJECT.": {$key} builds {$root} ({$declared[0]->location()})";
            }

            if ($selection['isExcept']) {
                continue;
            }

            $found = [
                ...$found,
                ...$this->siblingFindings($path, $line, $declared[0], $pages),
                ...$this->treeFindings($path, $line, $declared[0], $reads[$root] ?? []),
            ];

            $alongside = $this->index->pagesAlongside($declaringPages);

            if (count($selection['keys']) > 1 && ! $this->isReadOnPages($root, $alongside, $readsByPage)) {
                $found[] = "{$line}\t".self::EXCESS_SELECTION.": {$root} ({$declared[0]->location()})";
            }
        }

        return $found;
    }

    /**
     * The names the provide calls on the selection's pages give under the keys it injects, such as a host's prop, with
     * the pages those providers serve: a record's show lists the props of every tab it draws.
     *
     * @param  array<string, mixed>  $selection
     * @return array{list<string>, list<string>, list<string>}
     */
    private function providedTo(array $selection): array
    {
        $pages = $this->index->pagesAlongside($selection['pages']);
        $keys = [];
        $families = [];
        $providerPages = [];

        foreach ($selection['injected'] as $key) {
            foreach ($this->provided[$key] ?? [] as $provider) {
                $served = $this->index->pagesAlongside($provider['pages']);

                if (array_intersect($served, $pages) === []) {
                    continue;
                }

                $keys = [...$keys, ...$provider['keys']];
                $families = [...$families, ...$provider['keyFamilies']];
                $providerPages = [...$providerPages, ...$served];
            }
        }

        return [$keys, $families, $providerPages];
    }

    /**
     * @param  list<string>  $pages
     * @return list<string>
     */
    private function siblingFindings(string $path, int $line, PageRoot $root, array $pages): array
    {
        $resolverFile = $root->resolver === null ? null : $this->index->fileOf($root->resolver);

        if ($resolverFile === null) {
            return [];
        }

        $this->linked[$path][] = $resolverFile;
        $used = $this->classesUsedBy($resolverFile);
        $resolverPath = self::relative($resolverFile);
        $found = [];

        foreach ($this->index->siblingsOf($root, $pages) as $sibling) {
            if (in_array($sibling->resolver, $used, true)) {
                $found[] = "{$line}\t".self::SIBLING_READ.": {$root->name} builds {$sibling->name} "
                    ."({$resolverPath} uses {$sibling->resolver}, declared at {$sibling->location()})";
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * The classes a resolver names, with those its collaborating resolvers name in turn.
     *
     * @return list<string>
     */
    private function classesUsedBy(string $resolverFile): array
    {
        $direct = self::namesIn($resolverFile);
        $collaborators = array_filter($direct, fn (string $class) => str_ends_with($class, 'Resolver'));
        $files = array_filter(array_map($this->index->fileOf(...), $collaborators));
        $nested = array_map(self::namesIn(...), array_values($files));

        return array_values(array_unique([...$direct, ...array_merge([], ...$nested)]));
    }

    /** @return list<string> */
    private static function namesIn(string $file): array
    {
        $parsed = ParsedFile::fromCode($file, (string) file_get_contents($file));
        $nodes = NodeIndex::findInstanceOf($parsed->statements, Name::class);
        $names = array_map(fn (Name $name) => $name->toString(), $nodes);

        return array_values(array_unique($names));
    }

    /**
     * @param  list<string>  $fields
     * @return list<string>
     */
    private function treeFindings(string $path, int $line, PageRoot $root, array $fields): array
    {
        $dataFile = $root->dataTypes === [] ? null : $this->index->fileOf($root->dataTypes[0]);

        if ($fields === [] || in_array('*', $fields, true) || $dataFile === null) {
            return [];
        }

        $this->linked[$path][] = $dataFile;
        $unread = array_diff_key(self::nestedFieldsOf($dataFile), array_flip($fields));

        if ($unread === []) {
            return [];
        }

        $names = implode(', ', array_keys($unread));
        $first = array_values($unread)[0];

        return ["{$line}\t".self::WHOLE_TREE.": {$root->name} reads ".implode(', ', $fields)
            ." but builds {$names} (".self::relative($dataFile).":{$first})"];
    }

    /**
     * The fields of a Data class whose values are built by a read of their own: another class or a list.
     *
     * @return array<string, int>
     */
    private static function nestedFieldsOf(string $dataFile): array
    {
        $parsed = ParsedFile::fromCode($dataFile, (string) file_get_contents($dataFile));
        $class = NodeIndex::findFirstInstanceOf($parsed->statements, Class_::class);
        $fields = [];

        foreach ($class?->getMethod('__construct')->params ?? [] as $param) {
            $type = $param->type instanceof NullableType ? $param->type->type : $param->type;
            $isNested = $type instanceof Name || ($type instanceof Identifier && $type->toString() === 'array');

            if ($isNested && $param->var instanceof Variable && is_string($param->var->name)) {
                $fields[self::sentNameOf($param) ?? $param->var->name] = $param->getStartLine();
            }
        }

        return $fields;
    }

    /** The name a #[MapName('items')] field travels under to the page. */
    private static function sentNameOf(Param $param): string|null
    {
        foreach ($param->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $name = $attribute->name->getLast() === 'MapName' ? ($attribute->args[0]->value ?? null) : null;

                if ($name instanceof String_) {
                    return $name->value;
                }
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $pages
     * @param  array<string, array<string, true>>  $readsByPage
     */
    private function isReadOnPages(string $root, array $pages, array $readsByPage): bool
    {
        foreach ([...$pages, self::EVERY_PAGE] as $page) {
            if (isset($readsByPage[$page][$root])) {
                return true;
            }
        }

        return false;
    }

    /**
     * What every file provides to the components under it, by the provide key.
     *
     * @return array<string, list<array{keys: list<string>, keyFamilies: list<string>, pages: list<string>}>>
     */
    private function providedByKey(): array
    {
        $byKey = [];

        foreach ($this->frontend as $report) {
            foreach ($report['provided'] as $provided) {
                $byKey[$provided['key']][] = $provided;
            }
        }

        return $byKey;
    }

    /**
     * The props each page reads in any file it mounts.
     *
     * @return array<string, array<string, true>>
     */
    private function readsByPage(): array
    {
        $byPage = [];

        foreach ($this->frontend as $report) {
            foreach ($report['pages'] as $page) {
                $byPage[$page] = [...($byPage[$page] ?? []), ...array_fill_keys(array_keys($report['reads']), true)];
            }
        }

        return $byPage;
    }

    /**
     * @return array<string, array{
     *     selections: list<array<string, mixed>>,
     *     unresolved: list<array<string, mixed>>,
     *     provided: list<array{key: string, keys: list<string>, keyFamilies: list<string>, pages: list<string>}>,
     *     reads: array<string, list<string>>,
     *     pages: list<string>,
     * }>
     */
    private function scanFrontend(): array
    {
        $process = new Process(['node', '--experimental-strip-types', self::SCANNER, '--stdin'], base_path());
        $process->setInput(json_encode(array_map(self::relative(...), $this->files), JSON_THROW_ON_ERROR));
        $process->setTimeout(300);
        $process->mustRun();

        return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }

    public static function relative(string $path): string
    {
        return str_starts_with($path, base_path().'/') ? substr($path, strlen(base_path()) + 1) : $path;
    }
}
