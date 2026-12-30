<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use App\Engine\Options\Option;
use Override;
use ReflectionProperty;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\RenameMembersStep;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Renames class members and their references, or variables, by the rules in tools/refactoring/naming/renaming-members.md.
 * A rename is `method|property|constant <class> <old> <new>`, `variable <folder|file[:line]> <old> <new>` or
 * `argument <file:line> <old> <new>`, as words or lines of a --list file; `with=<class>,<class>` renames those classes' too.
 * A new name such as `models()->find` has every call of a method go through another one, and leaves the method itself.
 */
final class RenameMember extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  list<list<string>>  $renames
     * @param  list<string>  $with
     * @param  string  $root
     */
    public function __construct(
        private readonly array $renames,
        private readonly array $with,
        private readonly string $root = '',
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $renames = [];
        $words = [];
        $with = [];

        foreach ($arguments as $argument) {
            $line = trim($argument);

            if (Option::fromValue($line)->isEmpty() || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, 'with=')) {
                $named = explode(',', substr($line, 5));

                $with = [...$with, ...array_map(self::className(...), $named)];
            } elseif (str_contains($line, ' ')) {
                $segments = explode(' ', $line);

                $renames[] = array_values(array_filter($segments, static fn (string $word): bool => strlen($word) > 0));
            } else {
                $words[] = $line;
            }
        }

        if ($words !== []) {
            $renames[] = $words;
        }

        return new self($renames, $with);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [new RenameMembersStep($this->renames, $this->with, $this->root ?: dirname(__DIR__, 5))];
    }

    /**
     * @param  string  $name
     * @return string
     */
    private static function className(string $name): string
    {
        return ltrim($name, '\\');
    }

    // ----------[ Tests ]----------

    /**
     * How the arguments are read: renames as lines or as words, comments and blanks skipped, and the classes after
     * with= listed without a leading backslash; and a scope renamed at its calls through a query, a relation and a
     * builder of its model, its class and the models that take it from a trait.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string SCOPE_FIXTURES = 'tests/Fixtures/RefactorTools/RenameScopes';

            private const string COLUMN_FIXTURES = 'tests/Fixtures/RefactorTools/RenameColumns';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    ToolFixtureCase::onPackage(
                        'a selected package has its member renamed',
                        new RenameMember([['method', 'Fixture\\PackageShelf', 'open', 'unlock']], []),
                        'tests/Fixtures/RefactorTools/RenameSelectedPackage',
                    ),
                    new ToolFixtureCase(
                        'package members and package calls to journal members are renamed',
                        new RenameMember([
                            ['method', 'Fixture\\PackageShelf', 'open', 'unlock'],
                            ['method', 'Fixture\\JournalShelf', 'open', 'unlock'],
                        ], [], base_path('tests/Fixtures/RefactorTools/RenamePackages')),
                        [
                            'tests/Fixtures/RefactorTools/RenamePackages/app/JournalShelf.php',
                            'tests/Fixtures/RefactorTools/RenamePackages/packages/example/PackageShelf.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a scope a trait gives is renamed at its calls on a query, a relation, a documented builder and the class of a model that uses the trait, also where a list of scopes names it; another model\'s scope of the name and a builder of no known model stay',
                        new RenameMember([
                            [
                                'method',
                                'Tests\\Fixtures\\RefactorTools\\RenameScopes\\BelongsToShelf',
                                'ofShelf',
                                'forShelf',
                            ],
                        ], []),
                        [
                            self::SCOPE_FIXTURES.'/BelongsToShelf.php',
                            self::SCOPE_FIXTURES.'/Book.php',
                            self::SCOPE_FIXTURES.'/Magazine.php',
                            self::SCOPE_FIXTURES.'/Shelf.php',
                            self::SCOPE_FIXTURES.'/Library.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a column is renamed in its model\'s default, cast, scope and doc comments and wherever it is read; another class\'s property of the name stays',
                        new RenameMember([
                            ['property', 'Tests\\Fixtures\\RefactorTools\\RenameColumns\\Parcel', 'state', 'status'],
                        ], []),
                        [
                            self::COLUMN_FIXTURES.'/Depot.php',
                            self::COLUMN_FIXTURES.'/Lamp.php',
                            self::COLUMN_FIXTURES.'/Parcel.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a property of an object whose class the code does not say stays, also when no other class of ours has the name',
                        new RenameMember([
                            ['property', 'Tests\\Fixtures\\RefactorTools\\RenameUnknown\\Crate', 'shelf', 'rack'],
                        ], []),
                        ['tests/Fixtures/RefactorTools/RenameUnknown/Crate.php'],
                    ),
                    new ToolFixtureCase(
                        'a method is renamed on the object a test or the container makes of a class; on one made of a name nobody knows it stays',
                        new RenameMember([
                            ['method', 'Tests\\Fixtures\\RefactorTools\\RenameMade\\Lantern', 'burn', 'light'],
                        ], []),
                        [
                            'tests/Fixtures/RefactorTools/RenameMade/Harbour.php',
                            'tests/Fixtures/RefactorTools/RenameMade/Lantern.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a method gets its calls through another method of its class, also one named without calling it; the method itself and one of the name on another class stay',
                        new RenameMember([
                            [
                                'method',
                                'Tests\\Fixtures\\RefactorTools\\RenameThrough\\Boat',
                                'hoist',
                                'rigging()->hoist',
                            ],
                        ], []),
                        [
                            'tests/Fixtures/RefactorTools/RenameThrough/Boat.php',
                            'tests/Fixtures/RefactorTools/RenameThrough/Crew.php',
                            'tests/Fixtures/RefactorTools/RenameThrough/Flagpole.php',
                        ],
                    ),
                ];
            }

            public function test_a_rename_given_as_a_line_is_read_as_its_words(): void
            {
                $tool = RenameMember::fromArguments(['method App\Task cancel abort']);

                $this->assertSame([['method', 'App\Task', 'cancel', 'abort']], $this->property($tool, 'renames'));
                $this->assertSame([], $this->property($tool, 'with'));
            }

            public function test_a_rename_given_as_separate_words_is_one_rename(): void
            {
                $tool = RenameMember::fromArguments(['property', 'App\Task', 'title', 'name']);

                $this->assertSame([['property', 'App\Task', 'title', 'name']], $this->property($tool, 'renames'));
            }

            public function test_comments_and_blank_lines_are_skipped_and_with_lists_classes(): void
            {
                $tool = RenameMember::fromArguments([
                    '# a comment',
                    '    ',
                    'constant App\Task OPEN STARTED',
                    'with=\App\Plan,App\Phase',
                ]);

                $this->assertSame([['constant', 'App\Task', 'OPEN', 'STARTED']], $this->property($tool, 'renames'));
                $this->assertSame(['App\Plan', 'App\Phase'], $this->property($tool, 'with'));
            }

            /**
             * @param  RenameMember  $tool
             * @param  string  $name
             * @return mixed
             */
            private function property(RenameMember $tool, string $name): mixed
            {
                return new ReflectionProperty(RenameMember::class, $name)->getValue($tool);
            }
        };
    }
}
