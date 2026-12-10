<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\Domains\Domain;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Support\NameScan;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\StringScan;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Where code is declared: a Domain class is named <root>\<Name>\<Name>Domain, a file under the judged folders lies in a
 * domain, a shared folder or the starter-kit list, a file in a domain folder declares a namespace of that domain, and
 * starter-kit code uses no domain. A domain is each concrete Domain class among the walked files, its folder the one
 * its class file lies in. Each file keeps its Domain classes, its namespaces and, for a starter-kit file, its names.
 *
 * @extends ArchitectureValidator<array<string, mixed>>
 */
final readonly class DomainDeclarationValidator extends ArchitectureValidator
{
    /**
     * The starter-kit files that exist today, relative to app; new behaviour lives in a domain.
     */
    private const array PROJECT_STARTER_KIT_FILES = [
        'Providers/AppServiceProvider.php',
    ];

    /**
     * Each list left out judges the project: the domain folder is judged, no folder is shared or listed, and the
     * starter-kit files are the ones of app.
     *
     * @param  list<string>|null  $judgedFolders  the folders whose files must lie in a domain, shared folder or the list
     * @param  list<string>|null  $sharedFolders
     * @param  list<string>|null  $listedFiles  the starter-kit files that may lie outside every domain
     * @param  list<string>|null  $starterKitFiles  the files that may use no domain
     */
    public function __construct(
        private string $root = 'Domain',
        private array|null $judgedFolders = null,
        private array|null $sharedFolders = null,
        private array|null $listedFiles = null,
        private array|null $starterKitFiles = null,
    ) {}

    public function key(): string
    {
        $settings = [
            $this->root,
            $this->judgedFolders,
            $this->sharedFolders,
            $this->listedFiles,
            $this->starterKitFiles,
        ];

        if ($settings === ['Domain', null, null, null, null]) {
            return 'domain-declarations:1';
        }

        return 'domain-declarations:1-'.sha1(serialize($settings));
    }

    /**
     * @return list<string>
     */
    public function codeFiles(): array
    {
        return [base_path('composer.json')];
    }

    public function collect(ParsedFile $file): array
    {
        $facts = [['type' => 'file', 'path' => $file->path]];

        foreach (self::domainClassesIn($file) as $class) {
            $reflection = ParsedFile::reflectionOf($class);
            $facts[] = [
                'type' => 'domain',
                'class' => $class,
                'line' => $reflection->startLine(),
                'abstract' => $reflection->isAbstract(),
            ];
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Namespace_::class) as $namespace) {
            $facts[] = [
                'type' => 'namespace',
                'name' => $namespace->name?->toString() ?? '',
                'line' => $namespace->getStartLine(),
            ];
        }

        if (in_array($file->path, $this->starterKitFiles(), true)) {
            array_push($facts, ...$this->usesIn($file));
        }

        return $facts;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $facts
     * @return list<Violation>
     */
    public function validate(array $facts): array
    {
        $entries = self::entriesIn($facts);

        return [
            ...$this->misnamedDomainClasses($facts),
            ...$this->filesOutsideDomains($facts, $entries),
            ...$this->starterKitDomainUses($facts, $entries),
            ...self::namespacesOutsideDomains($facts, $entries),
        ];
    }

    public function message(): string
    {
        return 'Is the dependency right (add it to the Domain class, with the user\'s yes), or is the code misplaced?';
    }

    /**
     * The files that may use no domain: the given ones, or the starter-kit files of app.
     *
     * @return list<string>
     */
    private function starterKitFiles(): array
    {
        $project = array_map(fn (string $file) => app_path($file), self::PROJECT_STARTER_KIT_FILES);

        return $this->starterKitFiles ?? $project;
    }

    /**
     * The classes of the file that extend the Domain base.
     *
     * @return list<string>
     */
    private static function domainClassesIn(ParsedFile $file): array
    {
        $extending = array_filter(
            NodeIndex::findInstanceOf($file->statements, Class_::class),
            fn (Class_ $class) => $class->extends !== null,
        );

        if ($extending === []) {
            return [];
        }

        $names = array_filter($file->classNames(), ParsedFile::isExistingClass(...));

        return array_values(array_filter($names, fn (string $name) => ParsedFile::extendsType($name, Domain::class)));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function usesIn(ParsedFile $file): array
    {
        $roots = ProjectRootList::fromComposer(base_path('composer.json'));
        $uses = [...NameScan::of($file), ...$file->docblockNames(), ...StringScan::of($file, $roots)];

        return array_map(fn ($use) => ['type' => 'use', 'name' => $use->name, 'line' => $use->line], $uses);
    }

    /**
     * Each concrete Domain class among the walked files, with the namespace and folder it makes.
     *
     * @param  array<string, list<array<string, mixed>>>  $facts
     * @return list<array{name: string, namespace: string, folder: string}>
     */
    private static function entriesIn(array $facts): array
    {
        $entries = [];

        foreach ($facts as $path => $kept) {
            foreach (self::factsOf($kept, 'domain') as $domain) {
                if ($domain['abstract']) {
                    continue;
                }

                $namespace = substr($domain['class'], 0, (int) strrpos($domain['class'], '\\'));
                $entries[] = [
                    'name' => substr($namespace, (int) strrpos($namespace, '\\') + 1),
                    'namespace' => $namespace,
                    'folder' => dirname($path),
                ];
            }
        }

        return $entries;
    }

    /**
     * Every concrete Domain class is named <root>\<Name>\<Name>Domain.
     *
     * @param  array<string, list<array<string, mixed>>>  $facts
     * @return list<Violation>
     */
    private function misnamedDomainClasses(array $facts): array
    {
        $violations = [];
        $pattern = '/^'.self::regexQuote($this->root, '/').'\\\\(\w+)\\\\\1Domain$/';

        foreach ($facts as $path => $kept) {
            foreach (self::factsOf($kept, 'domain') as $domain) {
                if ($domain['abstract'] || self::regexMatch($pattern, $domain['class']) === 1) {
                    continue;
                }

                $violations[] = new Violation(
                    $path,
                    $domain['line'],
                    $domain['class'],
                    'none',
                    'none',
                    ViolationType::MisnamedDomainClass,
                );
            }
        }

        return $violations;
    }

    /**
     * A file of the judged folders lies in no domain, in none of the shared folders and not on the starter-kit list.
     *
     * @param  array<string, list<array<string, mixed>>>  $facts
     * @param  list<array{name: string, namespace: string, folder: string}>  $entries
     * @return list<Violation>
     */
    private function filesOutsideDomains(array $facts, array $entries): array
    {
        $violations = [];
        $judgedFolders = $this->judgedFolders ?? [base_path('domain')];

        foreach (array_keys($facts) as $path) {
            if (! self::liesIn($path, $judgedFolders)
                || self::isInADomain($path, $entries)
                || self::liesIn($path, $this->sharedFolders ?? [])
                || in_array($path, $this->listedFiles ?? [], true)) {
                continue;
            }

            $violations[] = new Violation($path, 1, $path, 'none', 'none', ViolationType::FileOutsideDomains);
        }

        return $violations;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $facts
     * @param  list<array{name: string, namespace: string, folder: string}>  $entries
     * @return list<Violation>
     */
    private function starterKitDomainUses(array $facts, array $entries): array
    {
        $violations = [];

        foreach ($facts as $path => $kept) {
            foreach (self::factsOf($kept, 'use') as $use) {
                $owner = array_find($entries, fn (array $entry) => self::owns($entry, $use['name']));

                if ($owner === null) {
                    continue;
                }

                $violations[] = new Violation(
                    $path,
                    $use['line'],
                    $use['name'],
                    'starter kit',
                    $owner['name'],
                    ViolationType::StarterKitUsesDomain,
                );
            }
        }

        return $violations;
    }

    /**
     * Every file in a domain folder declares a namespace inside that domain.
     *
     * @param  array<string, list<array<string, mixed>>>  $facts
     * @param  list<array{name: string, namespace: string, folder: string}>  $entries
     * @return list<Violation>
     */
    private static function namespacesOutsideDomains(array $facts, array $entries): array
    {
        $violations = [];

        foreach ($entries as $entry) {
            foreach ($facts as $path => $kept) {
                if (! str_starts_with($path, $entry['folder'].'/')) {
                    continue;
                }

                foreach (self::factsOf($kept, 'namespace') as $namespace) {
                    $name = $namespace['name'] === '' ? 'the global namespace' : $namespace['name'];

                    if (! self::owns($entry, $name.'\\')) {
                        $violations[] = new Violation(
                            $path,
                            $namespace['line'],
                            $name,
                            $entry['name'],
                            $entry['namespace'],
                            ViolationType::NamespaceOutsideDomain,
                        );
                    }
                }
            }
        }

        return $violations;
    }

    /**
     * @param  list<array<string, mixed>>  $kept
     * @return list<array<string, mixed>>
     */
    private static function factsOf(array $kept, string $type): array
    {
        return array_values(array_filter($kept, fn (array $fact) => $fact['type'] === $type));
    }

    /**
     * @param  array{name: string, namespace: string, folder: string}  $entry
     */
    private static function owns(array $entry, string $name): bool
    {
        return stripos(ltrim($name, '\\'), $entry['namespace'].'\\') === 0;
    }

    /**
     * @param  list<array{name: string, namespace: string, folder: string}>  $entries
     */
    private static function isInADomain(string $path, array $entries): bool
    {
        return array_any($entries, fn (array $entry) => str_starts_with($path, $entry['folder'].'/'));
    }

    /**
     * @param  list<string>  $folders
     */
    private static function liesIn(string $path, array $folders): bool
    {
        return array_any($folders, fn (string $folder) => str_starts_with($path, $folder.'/'));
    }
}
