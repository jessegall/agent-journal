<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\ExtensionRoot;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Extensions\Dto\ExtensionReading;
use App\Engine\Extensions\Dto\ExtensionRefusal;
use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\Enums\ExtensionRefusalType;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Reading\ExtensionName;
use App\Engine\Extensions\Reading\ReadDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Reads every reason an extension does not fit this journal, all of them at once. It loads nothing of the extension.
 */
final readonly class ExtensionFitReader
{
    private const string PATH_PATTERN = '~^[A-Za-z0-9._/-]+$~D';

    private const string STYLE_FILE = 'resources/css/journal.css';

    private const string SCREENS_FOLDER = 'replaces/';

    /**
     * @param  Migrator  $migrator
     * @param  DatabaseManager  $database
     * @param  Filesystem  $files
     * @param  ExtensionList  $installed
     * @param  DomainRegistry  $domains
     * @param  TakenRoots  $roots
     */
    public function __construct(
        private Migrator $migrator,
        private DatabaseManager $database,
        private Filesystem $files,
        private ExtensionList $installed,
        private DomainRegistry $domains,
        private TakenRoots $roots,
    ) {}

    /**
     * Why the files do not fit; empty when they do.
     *
     * @param  array<string, string>  $sources  the contents of each file by its path
     * @param  ExtensionReading  $reading
     * @param  string  $address  the web address the files came from
     * @return list<ExtensionRefusal>
     */
    public function refusalsOf(array $sources, ExtensionReading $reading, string $address): array
    {
        $paths = array_keys($sources);
        $refusals = [...$this->pathRefusals($paths), ...$this->screenRefusals($paths)];
        $named = $reading->facts->package
            ->flatMap(ExtensionName::of(?))
            ->map(static fn (ExtensionName $name): ExtensionName => $name->listing($reading->facts->domains));

        foreach ($named as $name) {
            return [...$refusals, ...$this->namedRefusals($name, $reading, $address, $paths)];
        }

        return [...$refusals, new ExtensionRefusal(ExtensionRefusalType::BadPackageName)];
    }

    /**
     * @param  list<string>  $paths
     * @return list<ExtensionRefusal>
     */
    private function pathRefusals(array $paths): array
    {
        $refusals = [];
        $seen = [];

        foreach ($paths as $path) {
            if (! self::isPlainPath($path)) {
                $refusals[] = self::refusal(ExtensionRefusalType::BadPath, $path);
            }

            $lower = mb_strtolower($path);

            if (isset($seen[$lower])) {
                $refusals[] = self::refusal(ExtensionRefusalType::SameNameButCapitals, $path);
            }

            $seen[$lower] = true;
        }

        return $refusals;
    }

    /**
     * @param  list<string>  $paths
     * @return list<ExtensionRefusal>
     */
    private function screenRefusals(array $paths): array
    {
        $refusals = [];

        if (array_any($paths, str_starts_with(?, self::SCREENS_FOLDER))) {
            $refusals[] = new ExtensionRefusal(ExtensionRefusalType::ReplacesScreens);
        }

        if (in_array(self::STYLE_FILE, $paths, true)) {
            $refusals[] = new ExtensionRefusal(ExtensionRefusalType::ChangesColors);
        }

        return $refusals;
    }

    /**
     * The refusals that need the name of the package.
     *
     * @param  ExtensionName  $name
     * @param  ExtensionReading  $reading
     * @param  string  $address
     * @param  list<string>  $paths
     * @return list<ExtensionRefusal>
     */
    private function namedRefusals(
        ExtensionName $name,
        ExtensionReading $reading,
        string $address,
        array $paths,
    ): array {
        $known = Extension::query()->forPackage($name->package)->option();

        $refusals = [
            ...$this->addressRefusals($name, $address, $known),
            ...$this->foreignFiles($name, $reading, $paths),
        ];

        if (in_array($name->package, $this->lockedPackages(), true)) {
            $refusals[] = self::refusal(ExtensionRefusalType::PackageTaken, $name->package);
        }

        return [
            ...$refusals,
            ...$reading->refusals,
            ...$this->takenNameRefusals($name, $reading),
            ...$this->takenRootRefusals($name, $reading),
            ...$this->prefixRefusals($name, $known),
            ...$this->migrationRefusals($name, $reading),
            ...$this->dataRefusals($reading, $known),
            ...$this->requirementRefusals($reading),
            ...$this->domainRefusals($reading),
            ...$this->classRefusals($name, $reading),
        ];
    }

    /**
     * @param  ExtensionName  $name
     * @param  string  $address
     * @param  Option<Extension>  $known
     * @return list<ExtensionRefusal>
     */
    private function addressRefusals(ExtensionName $name, string $address, Option $known = new None()): array
    {
        $isElsewhere = $known->filter(static fn (Extension $extension): bool => $extension->address !== $address)
            ->isDefined();

        if (! $isElsewhere) {
            return [];
        }

        $title = $known->flatMap(static fn (Extension $extension): Option => $extension->title)
            ->getOrElse($name->package);

        return [self::refusal(ExtensionRefusalType::OtherAddress, $title)];
    }

    /**
     * The files of lang and config that are not named after the extension, or after the domain whose folder holds them.
     *
     * @param  ExtensionName  $name
     * @param  ExtensionReading  $reading
     * @param  list<string>  $paths
     * @return list<ExtensionRefusal>
     */
    private function foreignFiles(ExtensionName $name, ExtensionReading $reading, array $paths): array
    {
        $own = self::ownFileNamesOf($name, $reading);

        $foreign = array_filter(
            $paths,
            static fn (string $path): bool => preg_match('~^((?:domain/[^/]+/)?)(?:lang|config)/~', $path, $found) === 1
                && ! in_array(pathinfo($path, PATHINFO_FILENAME), $own[$found[1]] ?? [], true),
        );

        return array_values(array_map(self::refusal(ExtensionRefusalType::ForeignFile, ?), $foreign));
    }

    /**
     * The names a text or config file may have, by the folder of the package it stands in.
     *
     * @param  ExtensionName  $name
     * @param  ExtensionReading  $reading
     * @return array<string, list<string>>
     */
    private static function ownFileNamesOf(ExtensionName $name, ExtensionReading $reading): array
    {
        $domains = array_filter($reading->facts->domains, DomainFolder::isListedOfExtension(...));

        if ($domains === []) {
            return [ReadDomain::PACKAGE_ROOT => [$name->key, ExtensionTableName::prefixOf($name->key)]];
        }

        $own = [];

        foreach ($domains as $domain) {
            $called = DomainFolder::listedNameOf($domain);
            $folder = ExtensionRoot::ofDomainClass($domain)->domainOf($domain);

            $own["domain/{$folder}/"] = [Str::kebab($called), Str::snake($called)];
        }

        return $own;
    }

    /**
     * Refuses a prefix that a table of the journal fits, or that another extension holds. The tables of the extension
     * itself, once it was installed, are its own.
     *
     * @param  ExtensionName  $name
     * @param  Option<Extension>  $known
     * @return list<ExtensionRefusal>
     */
    private function prefixRefusals(ExtensionName $name, Option $known = new None()): array
    {
        $own = $known->flatMap(static fn (Extension $extension): Option => $extension->installedFacts())
            ->map(static fn ($facts): array => $facts->tables)
            ->getOrElse([]);

        $tables = $this->database->connection()->getSchemaBuilder()->getTableListing(schemaQualified: false);

        foreach (array_diff($tables, $own) as $table) {
            if (ExtensionTableName::belongsTo($table, $name->key)) {
                return [self::refusal(ExtensionRefusalType::PrefixTaken, $table)];
            }
        }

        foreach (Extension::query()->otherThan($name->package)->get() as $other) {
            if (ExtensionTableName::clash($name->key, $other->key)) {
                return [self::refusal(ExtensionRefusalType::PrefixTaken, $other->package)];
            }
        }

        return [];
    }

    /**
     * @param  ExtensionName  $name
     * @param  ExtensionReading  $reading
     * @return list<ExtensionRefusal>
     */
    private function migrationRefusals(ExtensionName $name, ExtensionReading $reading): array
    {
        $own = base_path("vendor/{$name->package}/");
        $folders = [database_path('migrations'), ...$this->migrator->paths()];
        $folders = Arr::reject($folders, str_starts_with(?, $own));
        $ours = array_keys($this->migrator->getMigrationFiles(array_values($folders)));

        return array_values(array_map(
            self::refusal(ExtensionRefusalType::MigrationTaken, ?),
            array_intersect($reading->facts->migrations, $ours),
        ));
    }

    /**
     * Refuses a version that lacks a migration the kept data went through, and names the version it came from.
     *
     * @param  ExtensionReading  $reading
     * @param  Option<Extension>  $known
     * @return list<ExtensionRefusal>
     */
    private function dataRefusals(ExtensionReading $reading, Option $known = new None()): array
    {
        foreach ($known as $extension) {
            if (! $extension->hasDataNewerThan($reading->facts->migrations)) {
                return [];
            }

            $newest = $extension->versions()->whereNotNull('used_at')->orderByDesc('used_at')->value('version');

            return [self::refusal(ExtensionRefusalType::OlderThanData, (string) $newest)];
        }

        return [];
    }

    /**
     * @param  ExtensionReading  $reading
     * @return list<ExtensionRefusal>
     */
    private function requirementRefusals(ExtensionReading $reading): array
    {
        $loaded = array_map(mb_strtolower(...), get_loaded_extensions());
        $refusals = [];

        foreach ($reading->requirements as $requirement) {
            if ($requirement === 'php') {
                continue;
            }

            if (! str_starts_with($requirement, 'ext-')) {
                $refusals[] = self::refusal(ExtensionRefusalType::RequirementRefused, $requirement);

                continue;
            }

            $extension = mb_strtolower(Str::after($requirement, 'ext-'));

            if (! in_array($extension, $loaded, true)) {
                $refusals[] = self::refusal(ExtensionRefusalType::PhpExtensionMissing, $extension);
            }
        }

        return $refusals;
    }

    /**
     * @param  ExtensionReading  $reading
     * @return list<ExtensionRefusal>
     */
    private function domainRefusals(ExtensionReading $reading): array
    {
        $installed = array_map(
            static fn (InstalledExtension $extension): array => $extension->domains,
            $this->installed->active(),
        );

        $here = array_merge($this->domains->classes(), ...$installed);

        $missing = array_diff($reading->facts->requiredDomains, $here);

        return array_values(array_map(
            static fn (string $domain): ExtensionRefusal => self::refusal(
                ExtensionRefusalType::DomainMissing,
                Str::headline(Str::beforeLast(class_basename($domain), 'Domain')),
            ),
            $missing,
        ));
    }

    /**
     * The classes of the journal the code names that this journal does not have, all in one.
     *
     * @param  ExtensionName  $name
     * @param  ExtensionReading  $reading
     * @return list<ExtensionRefusal>
     */
    private function classRefusals(ExtensionName $name, ExtensionReading $reading): array
    {
        $missing = array_filter(
            $reading->usedClasses,
            static fn (string $class): bool => ! Str::startsWith($class, $name->namespaces())
                && ! class_exists($class) && ! interface_exists($class) && ! trait_exists($class),
        );

        if ($missing === []) {
            return [];
        }

        sort($missing);

        return [self::refusal(ExtensionRefusalType::ClassesMissing, implode(', ', $missing))];
    }

    /**
     * Each of its domains whose name a domain the journal lists has, other than the ones of this extension when it is
     * installed.
     *
     * @param  ExtensionName  $name
     * @param  ExtensionReading  $reading
     * @return list<ExtensionRefusal>
     */
    private function takenNameRefusals(ExtensionName $name, ExtensionReading $reading): array
    {
        $domains = $reading->facts->domains === [] ? [$name->domainClass()] : $reading->facts->domains;

        $isInstalled = array_any(
            $this->installed->active(),
            static fn (InstalledExtension $extension): bool => $extension->package === $name->package,
        );
        $mine = $isInstalled ? $domains : [];

        $others = array_diff($this->domains->classes(), $mine);
        $taken = array_map(DomainFolder::listedNameOf(...), $others);
        $refused = array_intersect(array_map(DomainFolder::listedNameOf(...), $domains), $taken);

        return array_values(array_map(self::refusal(ExtensionRefusalType::DomainNameTaken, ?), $refused));
    }

    /**
     * The namespace of an extension of several domains that the journal, a library or another extension has already.
     *
     * @param  ExtensionName  $name
     * @param  ExtensionReading  $reading
     * @return list<ExtensionRefusal>
     */
    private function takenRootRefusals(ExtensionName $name, ExtensionReading $reading): array
    {
        $isOfSeveral = array_any($reading->facts->domains, DomainFolder::isListedOfExtension(...));

        if (! $isOfSeveral || ! $this->roots->isTaken($name->bundleNamespace(), $name->package, base_path())) {
            return [];
        }

        return [self::refusal(ExtensionRefusalType::NamespaceTaken, rtrim($name->bundleNamespace(), '\\'))];
    }

    /**
     * Every package composer.lock holds.
     *
     * @return list<string>
     */
    private function lockedPackages(): array
    {
        $lock = $this->files->json(base_path('composer.lock'));

        $listed = array_values(Arr::only($lock, ['packages', 'packages-dev']));

        return array_column(array_merge(...$listed), 'name');
    }

    /**
     * Whether the path holds only plain steps, none empty, none upward and none that reads as an option.
     */
    private static function isPlainPath(string $path): bool
    {
        if (preg_match(self::PATH_PATTERN, $path) !== 1 || str_contains("/{$path}/", '//')) {
            return false;
        }

        return array_all(
            explode('/', $path),
            static fn (string $step): bool => ! in_array($step, ['.', '..'], true) && ! str_starts_with($step, '-'),
        );
    }

    /**
     * The refusal of the type about the name.
     */
    private static function refusal(ExtensionRefusalType $type, string $about): ExtensionRefusal
    {
        return new ExtensionRefusal($type, new Some($about));
    }
}
