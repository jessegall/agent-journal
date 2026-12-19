<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Enum_;
use PhpParser\Node\Stmt\Interface_;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainReach;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What stands in the core while only one domain uses it: a contract the core itself neither reads nor fills in, and a
 * class, a text or a shared component that is named after that domain. Each fault is
 * "path:line<TAB>the name<TAB>the domain".
 *
 * @phpstan-type FileFacts array{owner: string, declares: list<array{name: string, isContract: bool, location: string}>, fills: list<string>, reads: list<string>}
 *
 * @extends CodeValidator<FileFacts>
 */
final readonly class SingleDomainUseValidator extends CodeValidator
{
    /**
     * The domain a file lies in, as the first group.
     */
    private const string DOMAIN_FOLDER = '#(?:^|/)domain/((?:Core/)?[A-Z]\w*)/#';

    /**
     * A key of the core's texts in a string, as the first group.
     */
    private const string TEXT_KEY = '/["\']core\.([a-z0-9_.]+)["\']/';

    /**
     * A module a frontend file imports, as the first group.
     */
    private const string IMPORTED_MODULE = '/(?:from|import)\s*\(?\s*["\']([^"\']+)["\']/';

    /**
     * The folder of the project a path starts with: none, or that of the fixture it lies in.
     */
    private const string PROJECT_ROOT = '#^(?:tests/Fixtures/\w+/)?#';

    /**
     * The folders the aliases of the shared frontend stand for.
     */
    private const array ALIASES = [
        '@components/' => 'resources/js/components/',
        '@layouts/' => 'resources/js/layouts/',
        '@shared/' => 'resources/js/shared/',
        '@/' => 'resources/js/',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'single-domain-use:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*.php', '*.ts', '*.vue'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            base_path('bootstrap'),
            base_path('config'),
            base_path('lang'),
            base_path('routes'),
            base_path('resources/js'),
            ...self::domainCode(),
            ...self::domainFolders('resources/js'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = ltrim(Str::after($file->path, base_path()), '/');

        if (self::regexMatch('#/generated/|\.(?:test|fixture)\.ts$#', $relative) === 1) {
            return [];
        }

        $owner = self::regexMatch(self::DOMAIN_FOLDER, $relative, $found) === 1 ? $found[1] : DomainReach::CORE;

        $facts = match (true) {
            ! str_ends_with($relative, '.php') => self::frontendFacts($file, $relative),
            Str::contains($relative, 'lang/en/') => self::textFacts($file, $relative),
            default => self::classFacts($file, $relative),
        };

        return [[
            'owner' => $owner,
            ...$facts,
        ]];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $files = array_merge([], ...array_values($facts));
        $core = array_filter($files, static fn (array $file): bool => $file['owner'] === DomainReach::CORE);
        $filled = array_fill_keys(array_merge([], ...array_column($core, 'fills')), true);
        $textsOfCore = array_filter(array_merge([], ...array_column($core, 'reads')), static fn (string $name): bool => str_starts_with($name, 'core.'));
        $owners = new DomainReach($files)->ownersByName();
        $findings = [];

        foreach (array_merge([], ...array_column($core, 'declares')) as $declared) {
            $users = $owners[$declared['name']] ?? [];

            if (count($users) !== 1 || $users === [DomainReach::CORE] || in_array($declared['name'], $textsOfCore, true)) {
                continue;
            }

            $isMisplacedContract = $declared['isContract'] && ! isset($filled[$declared['name']]);

            if ($isMisplacedContract || self::isNamedAfter($declared['name'], $users[0])) {
                $findings[] = "{$declared['location']}\t{$declared['name']}\t{$users[0]}";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Move it into the domain that uses it: who reads a contract owns it, and a domain that fills it in names that '
            .'domain in its dependencies(). See "Core or domain".';
    }

    /**
     * The classes a file declares, the contracts they fill in and every other class it names.
     *
     * @param  ParsedFile  $file
     * @param  string  $relative
     * @return array{declares: list<array{name: string, isContract: bool, location: string}>, fills: list<string>, reads: list<string>}
     */
    private static function classFacts(ParsedFile $file, string $relative): array
    {
        $declares = [];
        $filled = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $filled = [...$filled, ...self::contractsOf($class)];

            if ($class->namespacedName !== null) {
                $declares[] = [
                    'name' => $class->namespacedName->toString(),
                    'isContract' => $class instanceof Interface_,
                    'location' => "{$relative}:{$class->getStartLine()}",
                ];
            }
        }

        $reads = [];
        $names = self::isServiceProvider($file) ? [] : NodeIndex::findInstanceOf($file->statements, Name::class);

        foreach ($names as $name) {
            $isFilledIn = in_array($name, $filled, true) || $name->getAttribute('parent') instanceof UseItem;

            if (! $isFilledIn && ! $name->isSpecialClassName() && self::isCoreClass($name->toString())) {
                $reads[] = $name->toString();
            }
        }

        $declaredNames = array_column($declares, 'name');

        return [
            'declares' => $declares,
            'fills' => array_map(static fn (Name $name): string => $name->toString(), $filled),
            'reads' => [...array_values(array_diff(array_unique($reads), $declaredNames)), ...self::textKeysIn($file)],
        ];
    }

    /**
     * Whether the file is a service provider, whose bindings use nothing they name.
     */
    private static function isServiceProvider(ParsedFile $file): bool
    {
        return array_any(
            NodeIndex::findInstanceOf($file->statements, Class_::class),
            static fn (Class_ $class): bool => $class->extends?->getLast() === 'ServiceProvider',
        );
    }

    /**
     * The contracts the class fills in, or the ones the interface builds on.
     *
     * @param  ClassLike  $class
     * @return list<Name>
     */
    private static function contractsOf(ClassLike $class): array
    {
        return match (true) {
            $class instanceof Class_, $class instanceof Enum_ => array_values($class->implements),
            $class instanceof Interface_ => array_values($class->extends),
            default => [],
        };
    }

    /**
     * Whether the name is a class of the core, or one of a fixture.
     */
    private static function isCoreClass(string $name): bool
    {
        return str_starts_with($name, 'App\\') || str_starts_with($name, 'Tests\\Fixtures\\');
    }

    /**
     * The texts of a language file, each by its whole key.
     *
     * @param  ParsedFile  $file
     * @param  string  $relative
     * @return array{declares: list<array{name: string, isContract: bool, location: string}>, fills: list<string>, reads: list<string>}
     */
    private static function textFacts(ParsedFile $file, string $relative): array
    {
        $declares = [];
        $prefix = basename($relative, '.php');

        foreach (explode("\n", $file->code) as $index => $line) {
            if (self::regexMatch('/^\s+\'([a-z0-9_.]+)\' =>/', $line, $found) === 1) {
                $declares[] = [
                    'name' => "{$prefix}.{$found[1]}",
                    'isContract' => false,
                    'location' => $relative.':'.($index + 1),
                ];
            }
        }

        return [
            'declares' => $declares,
            'fills' => [],
            'reads' => [],
        ];
    }

    /**
     * A file of the frontend by its path, with the modules and the texts it uses.
     *
     * @param  ParsedFile  $file
     * @param  string  $relative
     * @return array{declares: list<array{name: string, isContract: bool, location: string}>, fills: list<string>, reads: list<string>}
     */
    private static function frontendFacts(ParsedFile $file, string $relative): array
    {
        self::regexMatchAll(self::IMPORTED_MODULE, $file->code, $found);

        $modules = array_map(static fn (string $module): string => self::moduleNameOf($module, $relative), $found[1]);

        return [
            'declares' => [
                [
                    'name' => self::withoutExtension($relative),
                    'isContract' => false,
                    'location' => "{$relative}:1",
                ],
            ],
            'fills' => [],
            'reads' => [...array_values(array_unique($modules)), ...self::textKeysIn($file)],
        ];
    }

    /**
     * The path of an imported module from the project's root, without its extension.
     */
    private static function moduleNameOf(string $module, string $importer): string
    {
        foreach (self::ALIASES as $alias => $folder) {
            if (str_starts_with($module, $alias)) {
                self::regexMatch(self::PROJECT_ROOT, $importer, $root);

                return self::withoutExtension($root[0].$folder.substr($module, strlen($alias)));
            }
        }

        if (! str_starts_with($module, '.')) {
            return $module;
        }

        $folders = explode('/', dirname($importer));

        foreach (explode('/', $module) as $piece) {
            match ($piece) {
                '.' => null,
                '..' => array_pop($folders),
                default => $folders[] = $piece,
            };
        }

        return self::withoutExtension(implode('/', $folders));
    }

    /**
     * The path without the extension of a frontend file.
     */
    private static function withoutExtension(string $path): string
    {
        return self::regexReplace('/\.(?:vue|ts)$/', '', $path);
    }

    /**
     * The keys of the core's texts the file names.
     *
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function textKeysIn(ParsedFile $file): array
    {
        self::regexMatchAll(self::TEXT_KEY, $file->code, $found);

        return array_map(static fn (string $key): string => "core.{$key}", array_values(array_unique($found[1])));
    }

    /**
     * Whether the name holds the domain's name as a word, in one or in many: ChatTimeline for Chat.
     */
    private static function isNamedAfter(string $name, string $domain): bool
    {
        $word = Str::snake(Str::singular(basename($domain)));
        $words = '_'.Str::replace('.', '_', Str::snake(class_basename($name))).'_';

        return self::regexMatch('/_'.self::regexQuote($word, '/').'s?_/', self::regexReplace('/_+/', '_', $words)) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * What only one domain uses is found, and what is general or the core's own is not.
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
                    new FixtureCase(
                        'a contract only one domain reads is found, also through a class of the core, and so is what is named after its '
                            .'one user; what the core reads or fills in and what is general is not',
                        ['tests/Fixtures/SingleDomainUse'],
                        [
                            "tests/Fixtures/SingleDomainUse/app/LabelPlace.php:10\tTests\\Fixtures\\SingleDomainUse\\App\\LabelPlace\tShelves",
                            "tests/Fixtures/SingleDomainUse/app/LabelProvider.php:10\tTests\\Fixtures\\SingleDomainUse\\App\\LabelProvider\tShelves",
                            "tests/Fixtures/SingleDomainUse/app/ShelfCounter.php:10\tTests\\Fixtures\\SingleDomainUse\\App\\ShelfCounter\tShelves",
                            "tests/Fixtures/SingleDomainUse/lang/en/core.php:7\tcore.shelf.empty\tShelves",
                            "tests/Fixtures/SingleDomainUse/resources/js/components/ShelfRow.vue:1\ttests/Fixtures/SingleDomainUse/resources/js/components/ShelfRow\tShelves",
                        ],
                    ),
                ];
            }
        };
    }
}
