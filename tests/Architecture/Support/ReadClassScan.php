<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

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
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a read class that reads records is found and one that reads none is not', ['tests/Fixtures/ReadClasses'], [['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteReader', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Note']], ['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteRepository', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Note']], ['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteTitleQuery', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver']], ['line' => 10, 'class' => 'Tests\Fixtures\ReadClasses\WordReader', 'reaches' => []]]), new FixtureCase('every read class is a resolver', ['tests/Fixtures/ReadClasses'], [['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteReader', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Note']], ['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteRepository', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Note']], ['line' => 12, 'class' => 'Tests\Fixtures\ReadClasses\NoteTitleQuery', 'reaches' => ['Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver']], ['line' => 10, 'class' => 'Tests\Fixtures\ReadClasses\WordReader', 'reaches' => []]])];
    }
}
