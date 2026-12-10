<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every class named for a read (a Reader, a Query, a Finder or a Repository), with the classes it calls statically, makes with new
 * or takes in its constructor: what ReadClassesAreResolversTest reads to find a read that is no resolver.
 *
 * @extends ArchitectureValidator<array{line: int, class: string, reaches: list<string>}>
 */
final readonly class ReadClassScan extends ArchitectureValidator
{
    private const string READ_NAME = '/(Reader|Query|Finder|Repository)$/';

    /**
     * Folders of classes that are no reads whatever their name: a job that clones a GitHub repository, a value that
     * describes one.
     */
    private const string NO_READ_FOLDER = '#/(Jobs|Data)/#';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'read-classes-3';
    }

    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch(self::NO_READ_FOLDER, $file->path) === 1) {
            return [];
        }

        $classes = NodeIndex::findInstanceOf($file->statements, Class_::class);
        $readClasses = array_filter($classes, self::isNamedForARead(...));

        return array_values(array_map(self::findingOf(...), $readClasses));
    }

    private static function isNamedForARead(Class_ $class): bool
    {
        return $class->name !== null && self::regexMatch(self::READ_NAME, $class->name->toString()) === 1;
    }

    /**
     * @return array{line: int, class: string, reaches: list<string>}
     */
    private static function findingOf(Class_ $class): array
    {
        $calls = NodeIndex::findInstanceOf($class->stmts, StaticCall::class);
        $made = NodeIndex::findInstanceOf($class->stmts, New_::class);
        $reached = [
            ...array_map(self::classOfCall(...), $calls),
            ...array_map(self::classOfNew(...), $made),
            ...self::constructorTypesOf($class),
        ];

        return [
            'line' => $class->getStartLine(),
            'class' => (string) $class->namespacedName?->toString(),
            'reaches' => array_values(array_unique(array_filter($reached))),
        ];
    }

    private static function classOfCall(StaticCall $call): string
    {
        return $call->class instanceof Name ? $call->class->toString() : '';
    }

    private static function classOfNew(New_ $made): string
    {
        return $made->class instanceof Name ? $made->class->toString() : '';
    }

    /**
     * @return list<string>
     */
    private static function constructorTypesOf(Class_ $class): array
    {
        $constructor = $class->getMethod('__construct');

        if (! $constructor instanceof ClassMethod) {
            return [];
        }

        $types = [];

        foreach ($constructor->params as $parameter) {
            $types = [...$types, ...self::namesIn($parameter->type)];
        }

        return $types;
    }

    /**
     * @return list<string>
     */
    private static function namesIn(Node|null $type = null): array
    {
        if ($type === null) {
            return [];
        }

        $names = NodeIndex::findInstanceOf([$type], Name::class);

        $written = array_map(static fn (Name $name) => $name->toString(), $names);

        return $written;
    }

    // ----------[ Tests ]----------

    /**
     * A class named for a read (a Reader, a Query, a Finder or a Repository) that reads records, by a model or a resolver,
     * is a resolver itself. It fails on every place it finds.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('a read class that reads records is found and one that reads none is not', ['tests/Deprecated/Fixtures/ReadClasses'], [['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteReader', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Note']], ['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteRepository', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Note']], ['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteTitleQuery', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver']], ['line' => 10, 'class' => 'Tests\Fixtures\ReadClasses\WordReader', 'reaches' => []]]), new FixtureCase('every read class is a resolver', ['tests/Deprecated/Fixtures/ReadClasses'], [['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteReader', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Note']], ['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteRepository', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Note']], ['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteTitleQuery', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver']], ['line' => 10, 'class' => 'Tests\Fixtures\ReadClasses\WordReader', 'reaches' => []]])];
            }

            private const string FIXTURES = 'tests/Deprecated/Fixtures/ReadClasses';

            public function test_a_read_class_that_reads_records_is_found_and_one_that_reads_none_is_not(): void
            {
                $found = self::readClassesIn([base_path(self::FIXTURES)]);

                $this->assertSame([
                    'Tests\\Fixtures\\ReadClasses\\NoteReader',
                    'Tests\\Fixtures\\ReadClasses\\NoteRepository',
                    'Tests\\Fixtures\\ReadClasses\\NoteTitleQuery',
                ], $found);
            }

            public function test_every_read_class_is_a_resolver(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::readClassesIn($folders));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function readClassesIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(ReadClassScan::class, $folders) as $findings) {
                    foreach ($findings as $finding) {
                        if (self::isReadOutsideAResolver($finding['class'], $finding['reaches'])) {
                            $found[] = $finding['class'];
                        }
                    }
                }

                sort($found);

                return $found;
            }

            /**
             * @param  list<string>  $reaches
             */
            private static function isReadOutsideAResolver(string $class, array $reaches): bool
            {
                if (Reflector::extendsType($class, Resolver::class)) {
                    return false;
                }

                return array_any($reaches, self::readsRecords(...));
            }

            private static function readsRecords(string $class): bool
            {
                return Reflector::extendsType($class, Model::class) || Reflector::extendsType($class, Resolver::class);
            }
        };
    }
}
