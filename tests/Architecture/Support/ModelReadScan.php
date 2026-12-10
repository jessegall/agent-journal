<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Who reads which model: "read:Model::method" for a model's static query, "root:Model" for a RootModel, and
 * "resolver:Model:Full\\Name\\Of\\Resolver" for a model resolver and the model its modelClass() names.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ModelReadScan extends ArchitectureValidator
{
    private const string QUERIES = '/::(query|where\w*|find\w*|first\w*|count|exists)\(|->(newQuery|where\w*|first|get|exists|count|pluck|value|max|min|sum)\(/';

    private const string MAKES = '/(self|static)::(create|forceCreate|firstOrCreate|updateOrCreate|insert\w*)\(|->(save\w*|create)\(|new (self|static)\b/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'model-reads-7';
    }

    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            array_push($facts, ...self::factsOf($class, $file));
        }

        sort($facts);

        return array_values(array_unique($facts));
    }

    /**
     * @return list<string>
     */
    private static function factsOf(Class_ $class, ParsedFile $file): array
    {
        $name = (string) $class->name?->toString();

        return match (true) {
            self::isModel($class, $file) => [...self::rootOf($class, $name), ...self::staticReadsOf($class, $name, $file->code)],
            str_ends_with($name, 'Resolver') && str_contains($file->path, '/Resolvers/') => self::resolverOf($class, $file, $name),
            default => [],
        };
    }

    /**
     * Whether the class is a model: it extends a class and stands in a Models folder, outside the query machinery
     * under Models/Support.
     */
    private static function isModel(Class_ $class, ParsedFile $file): bool
    {
        $isInModels = str_contains($file->path, '/Models/') && ! str_contains($file->path, '/Models/Support/');

        return $isInModels && $class->extends !== null;
    }

    /**
     * @return list<string>
     */
    private static function staticReadsOf(Class_ $class, string $name, string $code): array
    {
        $reads = [];

        foreach ($class->getMethods() as $method) {
            $body = substr($code, $method->getStartFilePos(), $method->getEndFilePos() - $method->getStartFilePos() + 1);
            $isRead = self::regexMatch(self::QUERIES, $body) === 1 && self::regexMatch(self::MAKES, $body) !== 1;

            if ($method->isStatic() && $isRead) {
                $reads[] = "read:{$name}::{$method->name->toString()}";
            }
        }

        return $reads;
    }

    /**
     * The namespace the file declares, empty when it declares none.
     */
    private static function namespaceOf(ParsedFile $file): string
    {
        $namespace = NodeIndex::findFirstInstanceOf($file->statements, Namespace_::class);

        return (string) $namespace?->name?->toString();
    }

    /**
     * @return list<string>
     */
    private static function resolverOf(Class_ $class, ParsedFile $file, string $name): array
    {
        $fullName = self::namespaceOf($file).'\\'.$name;

        $modelClass = $class->getMethod('modelClass');

        if ($class->isAbstract() || $modelClass === null) {
            return [];
        }

        $model = self::modelNamedIn($modelClass->stmts ?? []);

        return ["resolver:{$model}:{$fullName}"];
    }

    /**
     * The model a modelClass() body hands back as Model::class.
     *
     * @param  list<Stmt>  $statements
     */
    private static function modelNamedIn(array $statements): string
    {
        $fetch = NodeIndex::findFirstInstanceOf($statements, ClassConstFetch::class);
        $isNamed = $fetch?->class instanceof Name;

        return $isNamed ? $fetch->class->getLast() : '';
    }

    /**
     * @return list<string>
     */
    private static function rootOf(Class_ $class, string $name): array
    {
        $implemented = array_map(static fn (Name $contract) => $contract->getLast(), $class->implements);

        return in_array('RootModel', $implemented, true) ? ["root:{$name}"] : [];
    }

    // ----------[ Tests ]----------

    /**
     * Records are read through resolvers: a model has no static method that queries, and only a model marked RootModel has
     * a resolver, exactly one, because every other model is read through the root it belongs to. It fails on every place
     * it finds.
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
                return [new FixtureCase('no class reads a model the old way', ['tests/Fixtures/ModelReads'], ['resolver:Note:Tests\Fixtures\ModelReads\Http\Resolvers\NoteResolver', 'read:Note::findNewest', 'root:Note', 'resolver:Note:Tests\Fixtures\ModelReads\Resolvers\ArchivedNoteResolver', 'resolver:NoteLine:Tests\Fixtures\ModelReads\Resolvers\NoteLineResolver', 'resolver:Note:Tests\Fixtures\ModelReads\Resolvers\NoteResolver']), new FixtureCase('static reads child and second resolvers are found and a constructor and a root are not', ['tests/Fixtures/ModelReads/Http/Resolvers/NoteResolver.php', 'tests/Fixtures/ModelReads/Models/Note.php', 'tests/Fixtures/ModelReads/Resolvers/ArchivedNoteResolver.php', 'tests/Fixtures/ModelReads/Resolvers/NoteLineResolver.php', 'tests/Fixtures/ModelReads'], ['resolver:Note:Tests\Fixtures\ModelReads\Http\Resolvers\NoteResolver', 'read:Note::findNewest', 'root:Note', 'resolver:Note:Tests\Fixtures\ModelReads\Resolvers\ArchivedNoteResolver', 'resolver:NoteLine:Tests\Fixtures\ModelReads\Resolvers\NoteLineResolver', 'resolver:Note:Tests\Fixtures\ModelReads\Resolvers\NoteResolver'])];
            }

            private const string FIXTURES = 'tests/Fixtures/ModelReads';

            public function test_static_reads_child_and_second_resolvers_are_found_and_a_constructor_and_a_root_are_not(): void
            {
                $expected = [
                    'tests/Fixtures/ModelReads/Http/Resolvers/NoteResolver.php: second resolver NoteResolver of Note',
                    'tests/Fixtures/ModelReads/Models/Note.php: static read Note::findNewest',
                    'tests/Fixtures/ModelReads/Resolvers/ArchivedNoteResolver.php: second resolver ArchivedNoteResolver of Note',
                    'tests/Fixtures/ModelReads/Resolvers/NoteLineResolver.php: resolver of a child NoteLine',
                ];

                $this->assertSame($expected, array_keys(self::findingsIn([base_path(self::FIXTURES)])));
            }

            public function test_no_class_reads_a_model_the_old_way(): void
            {
                $folders = [app_path(), ...DomainFileReader::domainCode()];

                $this->assertNoResults(self::findingsIn($folders));
            }

            /**
             * Every finding as "path: what", counted.
             *
             * @param  list<string>  $folders
             * @return array<string, int>
             */
            public static function findingsIn(array $folders): array
            {
                $factsByFile = ArchitectureTester::findingsInFolders(ModelReadScan::class, $folders);
                $roots = self::rootsIn($factsByFile);
                $firstResolvers = self::firstResolversIn($factsByFile);
                $found = [];

                foreach ($factsByFile as $path => $facts) {
                    foreach ($facts as $fact) {
                        [$type, $subject] = explode(':', $fact, 2);
                        $finding = self::findingOf($type, $subject, $roots, $firstResolvers);

                        if ($finding !== '') {
                            $found[self::relativeOf($path).': '.$finding] = 1;
                        }
                    }
                }

                ksort($found);

                return $found;
            }

            /**
             * @param  array<string, true>  $roots
             * @param  array<string, string>  $firstResolvers  the first resolver of each model, by the model's name
             */
            private static function findingOf(string $type, string $subject, array $roots, array $firstResolvers): string
            {
                return match ($type) {
                    'read' => "static read {$subject}",
                    'resolver' => self::resolverFinding($subject, $roots, $firstResolvers),
                    default => '',
                };
            }

            /**
             * @param  array<string, true>  $roots
             * @param  array<string, string>  $firstResolvers
             */
            private static function resolverFinding(string $subject, array $roots, array $firstResolvers): string
            {
                [$model, $resolver] = explode(':', $subject, 2);
                $shortName = class_basename($resolver);

                return match (true) {
                    ! isset($roots[$model]) => "resolver of a child {$model}",
                    $firstResolvers[$model] !== $resolver => "second resolver {$shortName} of {$model}",
                    default => '',
                };
            }

            /**
             * The resolver each model keeps, by its full name: the one named after it outside an Http folder, else the first
             * by name; every other one is a second.
             *
             * @param  array<string, list<string>>  $factsByFile
             * @return array<string, string>
             */
            private static function firstResolversIn(array $factsByFile): array
            {
                $resolvers = [];

                foreach ($factsByFile as $facts) {
                    foreach ($facts as $fact) {
                        if (str_starts_with($fact, 'resolver:')) {
                            [, $model, $resolver] = explode(':', $fact, 3);
                            $resolvers[$model][] = $resolver;
                        }
                    }
                }

                $first = [];

                foreach ($resolvers as $model => $named) {
                    usort($named, static fn (string $one, string $other) => self::keptFirst($model, $one, $other));
                    $first[$model] = $named[0];
                }

                return $first;
            }

            /**
             * Orders a model's resolvers so the one it keeps comes first: named after the model, then outside an Http folder,
             * then by name.
             */
            private static function keptFirst(string $model, string $one, string $other): int
            {
                $order = self::keepingRank($model, $one) <=> self::keepingRank($model, $other);

                return $order !== 0 ? $order : strcmp($one, $other);
            }

            /**
             * How far down a resolver comes in choosing the one a model keeps: 0 for its own name outside Http, 3 for neither.
             */
            private static function keepingRank(string $model, string $resolver): int
            {
                $isNamedAfterModel = class_basename($resolver) === "{$model}Resolver";
                $isInHttp = str_contains($resolver, '\\Http\\');

                return ($isNamedAfterModel ? 0 : 2) + ($isInHttp ? 1 : 0);
            }

            /**
             * @param  array<string, list<string>>  $factsByFile
             * @return array<string, true>
             */
            private static function rootsIn(array $factsByFile): array
            {
                $roots = [];

                foreach ($factsByFile as $facts) {
                    foreach ($facts as $fact) {
                        if (str_starts_with($fact, 'root:')) {
                            $roots[substr($fact, 5)] = true;
                        }
                    }
                }

                return $roots;
            }

            private static function relativeOf(string $path): string
            {
                $root = base_path().'/';

                return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
            }
        };
    }
}
