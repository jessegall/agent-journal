<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Moves;

use App\Engine\Options\Option;
use Generator;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Stmt\ClassLike;
use ReflectionProperty;
use Tests\Architecture\Engine\PackageFixtureRun;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\ClassMoveRefused;
use Tools\Refactoring\PHP\Support\PackageManifest;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Moves or renames classes with every reference, their files and the comments and strings that name them: given as
 * `Old New` pairs, or lines `Old New # why` of a --list file. A new name without a namespace renames the class in its
 * own namespace, and a pair `Old\Space\* New\Space\*` moves every class declared under the old namespace. In an extension
 * a namespace it does not have yet takes its folder from --folder='Domain\New\=src/', which composer.json then declares.
 */
final class ClassMover extends RefactorTool implements ArgumentReceiver
{
    /**
     * The end of a name that stands for every class under a namespace.
     */
    private const string EVERY_CLASS = '\\*';

    /**
     * The option that declares the folder of a new namespace of an extension.
     */
    private const string FOLDER_OPTION = '--folder=';

    // ----------[ Steps ]----------

    /**
     * @param  array<string, string>  $moves  old full class name to new full class name
     * @param  string  $root
     * @param  array<string, string>  $folders  the folder of each new namespace of an extension, by its prefix
     */
    public function __construct(private readonly array $moves, private readonly string $root, private readonly array $folders = []) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $words = [];
        $folders = [];

        foreach ($arguments as $argument) {
            if (str_starts_with($argument, self::FOLDER_OPTION)) {
                $folders = [...$folders, ...self::folderOf($argument)];

                continue;
            }

            $line = trim(explode('#', $argument, 2)[0]);

            array_push($words, ...array_values(array_filter(explode(' ', $line))));
        }

        if (count($words) % 2 !== 0 || $words === []) {
            throw ClassMoveRefused::unpaired($words);
        }

        $moves = [];

        foreach (array_chunk($words, 2) as [$old, $new]) {
            $old = ltrim($old, '\\');
            $new = ltrim($new, '\\');

            $moves[$old] = str_contains($new, '\\') ? $new : ClassNameText::namespaceOf($old).'\\'.$new;
        }

        return new self($moves, dirname(__DIR__, 5), $folders);
    }

    /**
     * The namespace prefix and the folder of one --folder option.
     *
     * @param  string  $option
     * @return array<string, string>
     */
    private static function folderOf(string $option): array
    {
        $written = substr($option, strlen(self::FOLDER_OPTION));
        $prefix = Str::before($written, '=');
        $folder = Str::after($written, '=');

        if (! str_contains($written, '=') || str_ends_with($written, '=') || ! str_ends_with($prefix, '\\')) {
            throw ClassMoveRefused::folderUnreadable($option);
        }

        return [ltrim($prefix, '\\') => $folder];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->moveClasses(...), UnusedImportDropper::class];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function moveClasses(CodebaseTree $tree): void
    {
        $this->declareFolders($tree);

        $moves = [];

        foreach ($this->moves as $old => $new) {
            $moves = [...$moves, ...self::expanded($tree, $old, $new)];
        }

        new MoveClassesStep($moves, $this->root)($tree);

        $this->forgetEmptied($tree);
        $this->forgetEmptiedTests($tree, $moves);
    }

    /**
     * Takes the line of a tests namespace out of composer.json once every class it declared has left it.
     *
     * @param  CodebaseTree  $tree
     * @param  array<string, string>  $moves
     */
    private function forgetEmptiedTests(CodebaseTree $tree, array $moves): void
    {
        if (! $tree->isPackage()) {
            return;
        }

        foreach (array_keys(PackageManifest::of($tree)->declaredStartingWith('')) as $prefix) {
            $isLeft = str_ends_with($prefix, '\\Tests\\')
                && array_any(array_keys($moves), static fn (string $old): bool => str_starts_with($old, $prefix))
                && ! array_any($moves, static fn (string $new): bool => str_starts_with($new, $prefix));

            if ($isLeft && ! self::declaresBeside($tree, $prefix, $moves)) {
                PackageManifest::of($tree)->forgetNamespace($prefix);
            }
        }
    }

    /**
     * Whether a class under the namespace stays in it.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $prefix
     * @param  array<string, string>  $moves
     * @return bool
     */
    private static function declaresBeside(CodebaseTree $tree, string $prefix, array $moves): bool
    {
        foreach (self::declaredUnder($tree, rtrim($prefix, '\\')) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (str_starts_with($name, $prefix) && ! isset($moves[$name])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function declareFolders(CodebaseTree $tree): void
    {
        if ($this->folders !== [] && ! $tree->isPackage()) {
            throw ClassMoveRefused::folderOutsideExtension();
        }

        foreach ($this->folders as $prefix => $folder) {
            PackageManifest::of($tree)->declare($prefix, $folder);
        }

        foreach ($this->wholeNamespaces($tree) as $from => $to) {
            PackageManifest::of($tree)->declareTestsAsFor($from, $to);
        }
    }

    /**
     * Takes an extension's old namespace out of its composer.json once every class under it has moved to a declared one.
     */
    private function forgetEmptied(CodebaseTree $tree): void
    {
        foreach ($this->wholeNamespaces($tree) as $from => $to) {
            PackageManifest::of($tree)->forgetNamespace($from);
        }
    }

    /**
     * Each namespace of an extension that moves whole to a declared one, by its old name.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, string>
     */
    private function wholeNamespaces(CodebaseTree $tree): array
    {
        $namespaces = [];

        foreach ($tree->isPackage() ? $this->moves : [] as $old => $new) {
            $to = substr($new, 0, -1);

            if (str_ends_with($old, self::EVERY_CLASS) && PackageManifest::of($tree)->folderDeclaredFor($to)->isDefined()) {
                $namespaces[substr($old, 0, -1)] = $to;
            }
        }

        return $namespaces;
    }

    /**
     * The one move, or, for a namespace pair, a move of every class declared under the old namespace.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $old
     * @param  string  $new
     * @return array<string, string>
     */
    private static function expanded(CodebaseTree $tree, string $old, string $new): array
    {
        if (! str_ends_with($old, self::EVERY_CLASS)) {
            return [$old => $new];
        }

        $from = substr($old, 0, -1);
        $to = substr($new, 0, -1);
        $moves = [];

        // A file names its namespace without the trailing separator, so the files are found by the bare namespace.
        foreach (self::declaredUnder($tree, rtrim($from, '\\')) as $class) {
            $named = Option::fromValue($class->namespacedName?->toString());

            foreach ($named as $name) {
                // A second type declared in another class's file moves with that file, not on its own.
                $hasSeparateFile = $tree->classDeclaration($name) !== null;

                if (str_starts_with($name, $from) && $hasSeparateFile) {
                    $moves[$name] = $to.substr($name, strlen($from));
                }
            }
        }

        return $moves;
    }

    /**
     * Every class of the files that name the namespace, the generated ones of an extension included.
     *
     * @param  CodebaseTree  $tree
     * @param  string  $namespace
     * @return Generator<int, ClassLike>
     */
    public static function declaredUnder(CodebaseTree $tree, string $namespace): Generator
    {
        foreach ($tree->nodesOf(ClassLike::class, $namespace) as [, $class]) {
            yield $class;
        }

        foreach ($tree->isPackage() ? $tree->generatedFiles() : [] as $file) {
            yield from $file->nodesOf(ClassLike::class);
        }
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a class and the class that uses it: a rename in the same namespace changes the declaration, the file's
     * place and the user's references, a move to another namespace adds the import, and the arguments read as pairs;
     * nothing is written.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string SPACE = 'Tests\Fixtures\RefactorTools\MoveClasses';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    ToolFixtureCase::onPackage(
                        'an extension moves to a new namespace in a new folder, its composer.json, tests and texts with it',
                        ClassMover::fromArguments([
                            'Domain\\Shelves\\* Domain\\Library\\*',
                            '--folder=Domain\\Library\\=library/',
                        ]),
                        'tests/Fixtures/RefactorTools/PackageClasses',
                    ),
                    ToolFixtureCase::onPackage(
                        'a class and its test move from one domain of an extension of several into another',
                        ClassMover::fromArguments([
                            'Library\\Shelves\\Books\\Book Library\\Loans\\Books\\Book',
                            'Library\\Shelves\\Tests\\BookTest Library\\Loans\\Tests\\BookTest',
                        ]),
                        'tests/Fixtures/RefactorTools/BundleClasses',
                    ),
                    ToolFixtureCase::onPackage(
                        'classes that take the name of one another\'s declarations are written through their namespaces',
                        ClassMover::fromArguments([
                            'Library\\Shelves\\ShelfApi Library\\Shelves\\RackApi',
                            'Library\\Shelves\\Contracts\\ShelfApi Library\\Shelves\\Contracts\\RackApi',
                            'Library\\Shelves\\ShelvesDomain Library\\Shelves\\RacksDomain',
                            'Library\\Shelves\\Models\\Shelf Library\\Shelves\\Models\\RacksDomain',
                        ]),
                        'tests/Fixtures/RefactorTools/Homonyms',
                    ),
                    ToolFixtureCase::onPackage(
                        'tests moved to a new folder are declared under autoload-dev and the old line goes',
                        ClassMover::fromArguments([
                            'Library\\Shelves\\Tests\\BookTest Library\\Loans\\Tests\\BookTest',
                            '--folder=Library\\Loans\\Tests\\=domain/Loans/checks/',
                        ]),
                        'tests/Fixtures/RefactorTools/MovedTests',
                    ),
                    new ToolFixtureCase(
                        'a rename in the same namespace changes the declaration, its file and every reference',
                        new ClassMover([self::SPACE.'\Ledger' => self::SPACE.'\Account'], base_path()),
                        [
                            'tests/Fixtures/RefactorTools/MoveClasses/Ledger.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/Auditor.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a move to another namespace gives the user an import',
                        new ClassMover([self::SPACE.'\Vault' => self::SPACE.'\Books\Vault'], base_path()),
                        [
                            'tests/Fixtures/RefactorTools/MoveClasses/Vault.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/Teller.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a class moved into a folder names itself by its short name and imports a neighbour its doc comments name',
                        new ClassMover([self::SPACE.'\Lamp' => self::SPACE.'\Lights\Lamp'], base_path()),
                        [
                            'tests/Fixtures/RefactorTools/MoveClasses/Lamp.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/Bulb.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'two neighbours that move together, one under a new name, still name each other without an import, in their doc comments too',
                        new ClassMover([
                            self::SPACE.'\Harbour\Ship' => self::SPACE.'\Sea\Ship',
                            self::SPACE.'\Harbour\Captain' => self::SPACE.'\Sea\Skipper',
                        ], base_path()),
                        [
                            'tests/Fixtures/RefactorTools/MoveClasses/Harbour/Ship.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/Harbour/Captain.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a class named through an imported namespace is followed inside that namespace and imported once it leaves it',
                        new ClassMover([
                            self::SPACE.'\Docks\Crane' => self::SPACE.'\Yard\Crane',
                            self::SPACE.'\Docks\Winch' => self::SPACE.'\Docks\Ropes\Winch',
                        ], base_path()),
                        [
                            'tests/Fixtures/RefactorTools/MoveClasses/Docks/Crane.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/Docks/Winch.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/Foreman.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'two moved classes that take one short name are written through their namespaces, never imported twice',
                        new ClassMover([
                            self::SPACE.'\Drivers\ClaudeDriver' => self::SPACE.'\Claude\Driver',
                            self::SPACE.'\Drivers\CodexDriver' => self::SPACE.'\Codex\Driver',
                        ], base_path()),
                        [
                            'tests/Fixtures/RefactorTools/MoveClasses/Drivers/ClaudeDriver.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/Drivers/CodexDriver.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/Registry.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'an interface that takes the name of the class it binds names that class through its namespace',
                        new ClassMover([
                            self::SPACE.'\Lockers\Contracts\Lockers' => self::SPACE.'\Lockers\Contracts\LockersApi',
                        ], base_path()),
                        [
                            'tests/Fixtures/RefactorTools/MoveClasses/Lockers/Contracts/Lockers.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/Lockers/LockersApi.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/LockerRoom.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a class that is gone while its new name is declared has only its references changed',
                        new ClassMover([self::SPACE.'\Papers\Ticket' => self::SPACE.'\Token'], base_path()),
                        [
                            'tests/Fixtures/RefactorTools/MoveClasses/Token.php',
                            'tests/Fixtures/RefactorTools/MoveClasses/Gate.php',
                        ],
                    ),
                ];
            }

            public function test_a_namespace_the_extension_lacks_is_refused_with_the_folder_to_give(): void
            {
                $refusals = [];

                try {
                    PackageFixtureRun::of(
                        ClassMover::fromArguments(['Domain\Shelves\* Domain\Library\*']),
                        base_path('tests/Fixtures/RefactorTools/PackageClasses/before'),
                        app(),
                    );
                } catch (ClassMoveRefused $refused) {
                    $refusals[] = $refused->getMessage();
                }

                $this->assertStringContainsString("--folder='Domain\\Library\\=src/'", implode($refusals));
            }

            public function test_a_new_name_without_a_namespace_stays_in_the_old_namespace(): void
            {
                $tool = ClassMover::fromArguments(['App\Notes\Memo Note']);

                $this->assertSame(['App\Notes\Memo' => 'App\Notes\Note'], $this->movesOf($tool));
            }

            public function test_pairs_may_span_lines_and_a_comment_after_the_hash_is_dropped(): void
            {
                $tool = ClassMover::fromArguments([
                    '\App\Notes\Memo \App\Archive\Memo # why',
                    'App\Notes\Entry App\Notes\Item',
                ]);

                $this->assertSame([
                    'App\Notes\Memo' => 'App\Archive\Memo',
                    'App\Notes\Entry' => 'App\Notes\Item',
                ], $this->movesOf($tool));
            }

            public function test_a_word_without_a_partner_is_refused(): void
            {
                $this->expectException(ClassMoveRefused::class);

                ClassMover::fromArguments(['App\Notes\Memo']);
            }

            /**
             * @param  ClassMover  $tool
             * @return array<string, string>
             */
            private function movesOf(ClassMover $tool): array
            {
                return new ReflectionProperty(ClassMover::class, 'moves')->getValue($tool);
            }
        };
    }
}
