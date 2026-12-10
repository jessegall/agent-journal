<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Deprecated\Domains\Bootstrappers\MorphAliasesBootstrapper;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Domains\DomainRegistry;
use App\Deprecated\Models\Support\Concerns\IsReadOnly;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Support\BoundaryValidator;
use Tests\Architecture\Support\FileOutsideEveryDomain;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Architecture\Support\PublicOwner;
use Tests\Architecture\Support\TableScan;
use Tests\Architecture\Support\TableType;
use Tests\Architecture\Support\TableUse;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Support\ViolationType;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain;
use Tests\Fixtures\Modules\Notes\Contracts\NoteResolver;
use Tests\Fixtures\Modules\Notes\NoteRecordReader;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Fixtures\Modules\Notes\Providers\NotesServiceProvider;

/**
 * Judges table use: each table belongs to the domain or Core whose migrations create it, and only that owner reads,
 * joins, keys or changes it; another owner asks it through what it exports. A file keeps the Domain classes it
 * declares, the table of each model it declares and every table its code names; the owners come from those facts.
 *
 * @extends ArchitectureValidator<TableUse|array{domain: string, folder: string}>
 */
final readonly class TableUseValidator extends ArchitectureValidator
{
    /**
     * The owner a violation names when the table belongs to no domain.
     */
    public const string NO_DOMAIN = 'no domain';

    private const string CORE = 'Core';

    private const string ROOT_MIGRATIONS = 'database/migrations';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'table-use:1';
    }

    public function paths(): array
    {
        return [
            ...parent::paths(),
            base_path(self::ROOT_MIGRATIONS),
            ...ParsedFile::filesMatching(base_path('domain/*/database/migrations')),
        ];
    }

    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/TableScan.php'),
            base_path('tests/Architecture/Support/TableUse.php'),
            base_path('tests/Architecture/Support/TableType.php'),
        ];
    }

    public function collect(ParsedFile $file): array
    {
        return [...self::domainsDeclaredIn($file), ...self::modelTablesIn($file), ...TableScan::of($file)];
    }

    /**
     * The table uses of every file outside the migration folders, and the faults of the migrations of every owner.
     *
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @return list<Violation>
     */
    public function validate(array $facts): array
    {
        $owners = self::ownersIn($facts);
        $codeFacts = array_filter(
            $facts,
            fn (string $path) => ! self::isMigration($path, $owners),
            ARRAY_FILTER_USE_KEY,
        );

        return [
            ...$this->violationsOf($facts, self::usesIn($codeFacts)),
            ...$this->migrationViolationsOf($facts, base_path(self::ROOT_MIGRATIONS)),
        ];
    }

    public function message(): string
    {
        return 'Is the dependency right (add it to the Domain class, with the user\'s yes), or is the code in the '
            .'wrong domain?';
    }

    /**
     * The table uses among the facts of files.
     *
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @return list<TableUse>
     */
    public static function usesIn(array $facts): array
    {
        $kept = array_merge([], ...array_values($facts));

        return array_values(array_filter($kept, fn (mixed $fact) => $fact instanceof TableUse));
    }

    /**
     * The faults of the table uses, judged against the owners the facts of the whole project name.
     *
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @param  list<TableUse>  $uses
     * @return list<Violation>
     */
    public function violationsOf(array $facts, array $uses): array
    {
        $owners = self::ownersIn($facts);
        $tableOwners = self::tableOwnersIn($facts, $owners);
        $faults = array_map(fn (TableUse $use) => self::violationOf($use, $owners, $tableOwners), $uses);

        return array_values(array_filter($faults));
    }

    /**
     * Tables created twice, migration file names used twice, and migrations of the root folder changing domain tables.
     *
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @return list<Violation>
     */
    public function migrationViolationsOf(array $facts, string $rootFolder): array
    {
        $owners = self::ownersIn($facts);
        $tableOwners = self::tableOwnersIn($facts, $owners);

        return [
            ...self::tablesCreatedTwice($facts, $owners),
            ...self::migrationNamesTwice($facts, $owners, $rootFolder),
            ...self::rootMigrationChanges($facts, $tableOwners, $rootFolder),
        ];
    }

    /**
     * The Domain classes the file declares, each with the folder it stands in.
     *
     * @return list<array{domain: string, folder: string}>
     */
    private static function domainsDeclaredIn(ParsedFile $file): array
    {
        $domains = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name !== null && ParsedFile::extendsType($name, Domain::class)) {
                $namespace = Str::beforeLast($name, '\\');
                $domains[] = ['domain' => Str::afterLast($namespace, '\\'), 'folder' => dirname($file->path)];
            }
        }

        return $domains;
    }

    /**
     * The table of each model the file declares; a read-only model is a view of a root it requires and never writes
     * that table.
     *
     * @return list<TableUse>
     */
    private static function modelTablesIn(ParsedFile $file): array
    {
        $uses = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name === null || ! ParsedFile::extendsType($name, Model::class)) {
                continue;
            }

            $model = ParsedFile::reflectionOf($name);

            if ($model->isAbstract() || $model->uses(IsReadOnly::class)) {
                continue;
            }

            $line = $class->name->getStartLine();
            $uses[] = new TableUse($file->path, $line, self::tableOf($class), TableType::ModelTable);
        }

        return $uses;
    }

    /**
     * The table of a model as Laravel resolves it: the Table attribute, the table property, or the snake case plural
     * of the class name.
     */
    private static function tableOf(Class_ $class): string
    {
        $named = self::attributeTableOf($class) ?? self::propertyTableOf($class);

        return $named ?? Str::snake(Str::pluralStudly($class->name->toString()));
    }

    private static function attributeTableOf(Class_ $class): string|null
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $argument = $attribute->args[0] ?? null;

                if ($attribute->name->toString() === Table::class && $argument?->value instanceof String_) {
                    return $argument->value->value;
                }
            }
        }

        return null;
    }

    private static function propertyTableOf(Class_ $class): string|null
    {
        foreach (NodeIndex::findInstanceOf($class->stmts, Property::class) as $property) {
            foreach ($property->props as $item) {
                if ($item->name->toString() === 'table' && $item->default instanceof String_) {
                    return $item->default->value;
                }
            }
        }

        return null;
    }

    /**
     * Core first, then every declared domain by name.
     *
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @return list<array{name: string, folder: string, migrations: string}>
     */
    private static function ownersIn(array $facts): array
    {
        $declared = array_values(array_filter(array_merge([], ...array_values($facts)), is_array(...)));
        $domains = array_map(self::domainOwner(...), $declared);
        usort($domains, fn (array $first, array $second) => strcmp($first['name'], $second['name']));

        $core = [
            'name' => self::CORE,
            'folder' => base_path('app'),
            'migrations' => base_path(self::ROOT_MIGRATIONS),
        ];

        return [$core, ...$domains];
    }

    /**
     * @param  array{domain: string, folder: string}  $declaration
     * @return array{name: string, folder: string, migrations: string}
     */
    private static function domainOwner(array $declaration): array
    {
        $folder = $declaration['folder'];
        $migrations = basename($folder) === 'src'
            ? dirname($folder).'/database/migrations'
            : $folder.'/Database/Migrations';

        return ['name' => $declaration['domain'], 'folder' => $folder, 'migrations' => $migrations];
    }

    /**
     * The owner of each table, the first whose migrations create it.
     *
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @param  list<array{name: string, folder: string, migrations: string}>  $owners
     * @return array<string, array{name: string, folder: string, migrations: string}>
     */
    private static function tableOwnersIn(array $facts, array $owners): array
    {
        $tableOwners = [];

        foreach ($owners as $owner) {
            foreach (self::creationsIn($facts, $owner) as $creation) {
                $tableOwners[$creation->table] ??= $owner;
            }
        }

        return $tableOwners;
    }

    /**
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @param  array{name: string, folder: string, migrations: string}  $owner
     * @return list<TableUse>
     */
    private static function creationsIn(array $facts, array $owner): array
    {
        $files = self::filesIn($facts, [$owner['migrations']]);
        $uses = self::usesIn(array_intersect_key($facts, array_flip($files)));

        return array_values(array_filter($uses, fn (TableUse $use) => $use->type === TableType::Create));
    }

    /**
     * The files of the facts that stand under one of the folders, in path order.
     *
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function filesIn(array $facts, array $folders): array
    {
        $files = array_filter(array_keys($facts), fn (string $path) => self::isUnder($path, $folders));
        sort($files);

        return array_values($files);
    }

    /**
     * @param  list<string>  $folders
     */
    private static function isUnder(string $path, array $folders): bool
    {
        return array_any($folders, fn (string $folder) => str_starts_with($path, $folder.DIRECTORY_SEPARATOR));
    }

    /**
     * @param  list<array{name: string, folder: string, migrations: string}>  $owners
     */
    private static function isMigration(string $path, array $owners): bool
    {
        return self::isUnder($path, array_column($owners, 'migrations'));
    }

    /**
     * @param  list<array{name: string, folder: string, migrations: string}>  $owners
     * @param  array<string, array{name: string, folder: string, migrations: string}>  $tableOwners
     */
    private static function violationOf(TableUse $use, array $owners, array $tableOwners): Violation|null
    {
        $user = self::ownerHolding($use->file, $owners);
        $owner = $tableOwners[$use->table] ?? null;

        $type = match (true) {
            $use->type === TableType::Create => null,
            $use->type === TableType::NotWritten => ViolationType::TableNotWritten,
            $use->type === TableType::PivotNotWritten => ViolationType::PivotNotWritten,
            $owner === null => ViolationType::TableOfNoDomain,
            $owner === $user => null,
            $use->type === TableType::ModelTable => ViolationType::ModelTableElsewhere,
            $use->type === TableType::Change => ViolationType::ChangesOtherTable,
            default => ViolationType::OtherOwnersTable,
        };

        if ($type === null) {
            return null;
        }

        $ownerName = $owner['name'] ?? self::NO_DOMAIN;

        return new Violation($use->file, $use->line, $use->table, $user['name'], $ownerName, $type);
    }

    /**
     * @param  list<array{name: string, folder: string, migrations: string}>  $owners
     * @return array{name: string, folder: string, migrations: string}
     */
    private static function ownerHolding(string $path, array $owners): array
    {
        return array_find($owners, fn (array $owner) => self::isHeldBy($path, $owner))
            ?? throw FileOutsideEveryDomain::for($path);
    }

    /**
     * Whether the file is in the owner's code or in its migration folder.
     *
     * @param  array{name: string, folder: string, migrations: string}  $owner
     */
    private static function isHeldBy(string $path, array $owner): bool
    {
        return self::isUnder($path, [$owner['folder'], $owner['migrations']]);
    }

    /**
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @param  list<array{name: string, folder: string, migrations: string}>  $owners
     * @return list<Violation>
     */
    private static function tablesCreatedTwice(array $facts, array $owners): array
    {
        $firsts = [];
        $violations = [];

        foreach ($owners as $owner) {
            foreach (self::creationsIn($facts, $owner) as $creation) {
                $firsts[$creation->table] ??= $creation;
                $first = $firsts[$creation->table];

                if ($first->file !== $creation->file) {
                    $violations[] = new Violation(
                        $creation->file,
                        $creation->line,
                        $creation->table,
                        $owner['name'],
                        $first->file,
                        ViolationType::TableCreatedTwice,
                    );
                }
            }
        }

        return $violations;
    }

    /**
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @param  list<array{name: string, folder: string, migrations: string}>  $owners
     * @return list<Violation>
     */
    private static function migrationNamesTwice(array $facts, array $owners, string $rootFolder): array
    {
        $folders = array_values(array_unique([$rootFolder, ...array_column($owners, 'migrations')]));
        $seen = [];
        $violations = [];

        foreach (self::filesIn($facts, $folders) as $file) {
            $name = basename($file);

            if (isset($seen[$name])) {
                $usingDomain = self::ownerNameOf($file, $owners);
                $violations[] = new Violation(
                    $file,
                    1,
                    $name,
                    $usingDomain,
                    $seen[$name],
                    ViolationType::MigrationNameTwice,
                );

                continue;
            }

            $seen[$name] = $file;
        }

        return $violations;
    }

    /**
     * @param  list<array{name: string, folder: string, migrations: string}>  $owners
     */
    private static function ownerNameOf(string $path, array $owners): string
    {
        $owner = array_find($owners, fn (array $candidate) => self::isHeldBy($path, $candidate));

        return $owner['name'] ?? self::ROOT_MIGRATIONS;
    }

    /**
     * @param  array<string, list<TableUse|array{domain: string, folder: string}>>  $facts
     * @param  array<string, array{name: string, folder: string, migrations: string}>  $tableOwners
     * @return list<Violation>
     */
    private static function rootMigrationChanges(array $facts, array $tableOwners, string $rootFolder): array
    {
        $rootFiles = self::filesIn($facts, [$rootFolder]);
        $uses = self::usesIn(array_intersect_key($facts, array_flip($rootFiles)));
        $violations = [];

        foreach ($uses as $use) {
            $owner = $tableOwners[$use->table] ?? null;

            // Core's migrations are the root ones, so only a package's table changed from them is refused.
            if ($owner !== null && $owner['name'] !== self::CORE && $use->type === TableType::Change) {
                $violations[] = new Violation(
                    $use->file,
                    $use->line,
                    $use->table,
                    self::ROOT_MIGRATIONS,
                    $owner['name'],
                    ViolationType::RootMigrationChangesDomainTable,
                );
            }
        }

        return $violations;
    }

    // ----------[ Tests ]----------

    /**
     * A module outside the domain folder, registered beside the domains as a package would be, is discovered like a domain
     * and judged by every boundary check in both directions: what it uses, and what others use of it.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            public function test_a_registered_module_is_discovered_with_its_listeners_migrations_and_bindings(): void
            {
                $notes = $this->registry()->get('Notes');

                $this->assertContains($notes->listenerFolder(), $this->registry()->listenerFolders());
                $this->assertFileExists($notes->migrationFolder().'/2026_11_19_000001_create_module_notes.php');

                new MorphAliasesBootstrapper()($notes);
                $this->app->register(NotesServiceProvider::class);

                $this->assertInstanceOf(NoteRecordReader::class, $this->app->make(NoteResolver::class));
            }

            private function registry(): DomainRegistry
            {
                $domainClasses = DomainRegistry::installedClasses(base_path());

                return DomainRegistry::from([...$domainClasses, DispatchFixtureDomain::class, NotesDomain::class]);
            }

            private function roots(): ProjectRootList
            {
                return ProjectRootList::fromComposer(base_path('composer.json'));
            }

            private function boundaryValidator(): BoundaryValidator
            {
                return new BoundaryValidator($this->registry()->all(), $this->roots());
            }

            private function tableValidator(): TableUseValidator
            {
                return new TableUseValidator();
            }

            /**
             * The facts of the project, the module and the dispatch fixture, which name the owners of the tables.
             *
             * @return array<string, list<mixed>>
             */
            private function tableFacts(): array
            {
                $notes = $this->registry()->get('Notes');
                $dispatch = $this->registry()->get('DispatchFixture');
                $paths = [...$this->tableValidator()->paths(), $notes->folder, $notes->migrationFolder(), $dispatch->folder];

                return ArchitectureTester::findingsByFile(TableUseValidator::class, $paths);
            }

            /**
             * @return list<PublicOwner>
             */
            private function publicOwners(): array
            {
                return [
                    PublicOwner::core(),
                    ...array_map(PublicOwner::fromDomain(...), $this->registry()->all()),
                ];
            }
        };
    }
}
