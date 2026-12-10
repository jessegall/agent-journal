<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Namespace_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('no class reads a model the old way', ['tests/Fixtures/ModelReads'], ['resolver:Note:Tests\Fixtures\ModelReads\Http\Resolvers\NoteResolver', 'read:Note::findNewest', 'root:Note', 'resolver:Note:Tests\Fixtures\ModelReads\Resolvers\ArchivedNoteResolver', 'resolver:NoteLine:Tests\Fixtures\ModelReads\Resolvers\NoteLineResolver', 'resolver:Note:Tests\Fixtures\ModelReads\Resolvers\NoteResolver']), new FixtureCase('static reads child and second resolvers are found and a constructor and a root are not', ['tests/Fixtures/ModelReads/Http/Resolvers/NoteResolver.php', 'tests/Fixtures/ModelReads/Models/Note.php', 'tests/Fixtures/ModelReads/Resolvers/ArchivedNoteResolver.php', 'tests/Fixtures/ModelReads/Resolvers/NoteLineResolver.php', 'tests/Fixtures/ModelReads'], ['resolver:Note:Tests\Fixtures\ModelReads\Http\Resolvers\NoteResolver', 'read:Note::findNewest', 'root:Note', 'resolver:Note:Tests\Fixtures\ModelReads\Resolvers\ArchivedNoteResolver', 'resolver:NoteLine:Tests\Fixtures\ModelReads\Resolvers\NoteLineResolver', 'resolver:Note:Tests\Fixtures\ModelReads\Resolvers\NoteResolver'])];
    }
}
