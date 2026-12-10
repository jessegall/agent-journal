<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\IdOnlyReads;

/**
 * A handler's read of a #[Bind] resolver used only for the id its command carries, and a #[Bind] resolver it never
 * reads. IdOnlyQueriesTest reads it; `php tools/refactor id-only-reads` fixes both.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class IdOnlyReadScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'id-only-reads:1';
    }

    /**
     * @return list<string>
     */
    public function collect(ParsedFile $file): array
    {
        $reads = array_map(self::findingOf(...), self::readsIn($file->statements));
        $unread = array_map(self::unreadFindingOf(...), self::unreadIn($file->statements));

        return [...$reads, ...$unread];
    }

    /**
     * Each resolver property of a handler that nothing in its class reads: the handler, the constructor parameter,
     * the resolver's short name, whether it locks, and the command value a class lock reads when it is not the usual
     * one.
     *
     * @param  list<Stmt>  $statements
     * @return list<array{handler: string, name: string, parameter: Node\Param, constructor: Stmt\ClassMethod, class: Stmt\Class_, resolver: string, locked: bool, id: string}>
     */
    public static function unreadIn(array $statements): array
    {
        $unread = [];

        $classes = NodeIndex::findInstanceOf($statements, Stmt\Class_::class);

        foreach (array_filter($classes, self::isHandler(...)) as $class) {
            $constructor = $class->getMethod('__construct');

            foreach ($constructor->params ?? [] as $parameter) {
                $entry = self::unreadEntryOf($class, $constructor, $parameter);

                if ($entry !== null) {
                    $unread[] = $entry;
                }
            }
        }

        return $unread;
    }

    /**
     * @param  array{handler: string, name: string, resolver: string, locked: bool}  $unread
     */
    public static function unreadFindingOf(array $unread): string
    {
        $name = $unread['name'];
        $keep = $unread['locked'] ? " and lock its record with #[Lock({$unread['resolver']}::class)] on the class" : '';

        return "{$unread['handler']}::\${$name} is read nowhere: delete it{$keep}";
    }

    /**
     * The entry of a #[Bind] resolver parameter no $this-> fetch of the class reads, or null.
     *
     * @return array{handler: string, name: string, parameter: Node\Param, constructor: Stmt\ClassMethod, class: Stmt\Class_, resolver: string, locked: bool, id: string}|null
     */
    private static function unreadEntryOf(Stmt\Class_ $class, Stmt\ClassMethod $constructor, Node\Param $parameter): array|null
    {
        $name = $parameter->var instanceof Expr\Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
        $bind = self::bindOf($parameter);

        if ($name === '' || $bind === null || ! $parameter->type instanceof Node\Name || self::isRead($class, $name)) {
            return null;
        }

        return [
            'handler' => (string) $class->name,
            'name' => $name,
            'parameter' => $parameter,
            'constructor' => $constructor,
            'class' => $class,
            'resolver' => $parameter->type->getLast(),
            'locked' => self::hasAttribute($parameter, 'Lock'),
            'id' => $bind,
        ];
    }

    private static function isRead(Stmt\Class_ $class, string $property): bool
    {
        $fetches = NodeIndex::findInstanceOf($class->stmts, Expr\PropertyFetch::class);

        return array_any($fetches, static fn (Expr\PropertyFetch $fetch) => $fetch->var instanceof Expr\Variable
            && $fetch->var->name === 'this' && $fetch->name instanceof Node\Identifier && $fetch->name->toString() === $property);
    }

    private static function hasAttribute(Node\Param $parameter, string $name): bool
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === $name) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Each id-only read of the file: the handler, the read statement, its variable, its id uses and the command's
     * value that holds the id.
     *
     * @param  list<Stmt>  $statements
     * @return list<array{handler: string, method: Stmt\ClassMethod, read: Stmt\Expression, variable: string, uses: list<Expr\PropertyFetch>, id: string}>
     */
    public static function readsIn(array $statements): array
    {
        $reads = [];

        $classes = NodeIndex::findInstanceOf($statements, Stmt\Class_::class);

        foreach (array_filter($classes, self::isHandler(...)) as $class) {
            $handle = $class->getMethod('handle');

            if ($handle !== null) {
                $reads = [...$reads, ...self::readsOf((string) $class->name, $handle, self::boundIdsOf($class))];
            }
        }

        return $reads;
    }

    /**
     * @param  array{handler: string, variable: string, id: string}  $read
     */
    public static function findingOf(array $read): string
    {
        return "{$read['handler']}::handle reads \${$read['variable']} only for its id: use {$read['id']}";
    }

    private static function isHandler(Stmt\Class_ $class): bool
    {
        foreach ($class->implements as $interface) {
            if ($interface->getLast() === 'CommandHandler') {
                return true;
            }
        }

        return false;
    }

    /**
     * The constructor's #[Bind] properties with the command value each reads its id from: the bound name, or the
     * property's name with Id.
     *
     * @return array<string, string>
     */
    private static function boundIdsOf(Stmt\Class_ $class): array
    {
        $bound = [];

        $constructor = $class->getMethod('__construct');
        $parameters = $constructor === null ? [] : $constructor->params;

        foreach ($parameters as $parameter) {
            $name = $parameter->var instanceof Expr\Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
            $bind = self::bindOf($parameter);

            if ($name !== '' && $bind !== null) {
                $bound[$name] = $bind === '' ? "{$name}Id" : $bind;
            }
        }

        return array_filter($bound, static fn (string $id) => ! str_contains($id, '.'));
    }

    /**
     * The name a #[Bind] on the parameter reads, empty for its own name, or null when it has none.
     */
    private static function bindOf(Node\Param $parameter): string|null
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() !== 'Bind') {
                    continue;
                }

                $value = $attribute->args[0]->value ?? null;

                return $value instanceof Node\Scalar\String_ ? $value->value : '';
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $boundIds
     * @return list<array{handler: string, method: Stmt\ClassMethod, read: Stmt\Expression, variable: string, uses: list<Expr\PropertyFetch>, id: string}>
     */
    private static function readsOf(string $handler, Stmt\ClassMethod $handle, array $boundIds): array
    {
        $commandName = $handle->params[0]->var ?? null;
        $command = $commandName instanceof Expr\Variable && is_string($commandName->name) ? $commandName->name : 'command';
        $reads = [];

        $expressions = array_filter($handle->stmts ?? [], self::isExpression(...));

        foreach ($expressions as $statement) {
            $read = self::boundReadOf($statement, $boundIds);

            if ($read === null) {
                continue;
            }

            [$variable, $property] = $read;
            $uses = self::idUsesOf($handle, $variable);

            if ($uses !== null) {
                $id = "\${$command}->{$boundIds[$property]}";
                $reads[] = ['handler' => $handler, 'method' => $handle, 'read' => $statement, 'variable' => $variable, 'uses' => $uses, 'id' => $id];
            }
        }

        return $reads;
    }

    /**
     * @phpstan-assert-if-true Stmt\Expression $statement
     */
    private static function isExpression(Stmt $statement): bool
    {
        return $statement instanceof Stmt\Expression;
    }

    /**
     * The variable and the property of a statement $x = $this->property->resolve() on a bound resolver, or null.
     *
     * @param  array<string, string>  $boundIds
     * @return array{string, string}|null
     */
    private static function boundReadOf(Stmt\Expression $statement, array $boundIds): array|null
    {
        $assign = $statement->expr;
        $call = $assign instanceof Expr\Assign ? $assign->expr : null;
        $isResolve = $call instanceof Expr\MethodCall && $call->name instanceof Node\Identifier
            && $call->name->toString() === 'resolve' && $call->args === [];
        $fetch = $isResolve ? $call->var : null;
        $isPropertyOfThis = $fetch instanceof Expr\PropertyFetch && $fetch->var instanceof Expr\Variable
            && $fetch->var->name === 'this' && $fetch->name instanceof Node\Identifier;
        $property = $isPropertyOfThis ? $fetch->name->toString() : '';
        $variable = $assign instanceof Expr\Assign && $assign->var instanceof Expr\Variable ? $assign->var->name : null;

        if (! is_string($variable) || ! isset($boundIds[$property])) {
            return null;
        }

        return [$variable, $property];
    }

    /**
     * The $variable->id fetches in handle when they are every other use of the variable, or null.
     *
     * @return list<Expr\PropertyFetch>|null
     */
    private static function idUsesOf(Stmt\ClassMethod $handle, string $variable): array|null
    {
        $variables = NodeIndex::findInstanceOf($handle->stmts ?? [], Expr\Variable::class);
        $names = array_filter($variables, static fn (Expr\Variable $named) => $named->name === $variable);
        $fetches = NodeIndex::findInstanceOf($handle->stmts ?? [], Expr\PropertyFetch::class);
        $ids = array_filter($fetches, static fn (Expr\PropertyFetch $fetch) => $fetch->var instanceof Expr\Variable
            && $fetch->var->name === $variable && $fetch->name instanceof Node\Identifier && $fetch->name->toString() === 'id');
        $isOnlyForId = $ids !== [] && count($names) === count($ids) + 1;

        return $isOnlyForId ? array_values($ids) : null;
    }

    /**
     * The tool that fixes what the rule finds.
     */
    public function fixingTool(): RefactorTool|null
    {
        return new IdOnlyReads();
    }

    // ----------[ Tests ]----------

    /**
     * No command handler reads a record only for its id: the command already carries it under the name its #[Bind]
     * reads, and each child command reads and refuses a missing record itself.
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
                return [new FixtureCase('a read used only for its id and an unread resolver are found and a read that changes its record is not', ['tests/Fixtures/IdOnlyReads'], ['ForwardNoteHandler::$note is read nowhere: delete it and lock its record with #[Lock(NoteResolver::class)] on the class', 'HandOverNoteHandler::handle reads $note only for its id: use $command->noteId'], leftAfterTool: []), new FixtureCase('no handler reads a record only for its id', ['tests/Fixtures/IdOnlyReads'], ['ForwardNoteHandler::$note is read nowhere: delete it and lock its record with #[Lock(NoteResolver::class)] on the class', 'HandOverNoteHandler::handle reads $note only for its id: use $command->noteId'])];
            }

            private const string FIXTURES = 'tests/Fixtures/IdOnlyReads';

            private const string FIX = 'Replace each read with its command id, then delete the unread resolvers: run php tools/refactor id-only-reads --apply --in=app,domain';

            public function test_a_read_used_only_for_its_id_and_an_unread_resolver_are_found_and_a_read_that_changes_its_record_is_not(): void
            {
                $read = IdOnlyReadScan::findingOf(['handler' => 'HandOverNoteHandler', 'variable' => 'note', 'id' => '$command->noteId']);
                $unread = IdOnlyReadScan::unreadFindingOf(['handler' => 'ForwardNoteHandler', 'name' => 'note', 'resolver' => 'NoteResolver', 'locked' => true]);
                $expected = [$unread, $read];

                $this->assertSame($expected, self::findingsIn([base_path(self::FIXTURES)]));
            }

            public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
            {
                $found = self::findingsAfterTool(new IdOnlyReads(), IdOnlyReadScan::class, [self::FIXTURES]);

                $this->assertSame([], $found);
            }

            public function test_no_handler_reads_a_record_only_for_its_id(): void
            {
                $found = self::findingsIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($found, self::FIX);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function findingsIn(array $folders): array
            {
                $found = [];

                foreach (ArchitectureTester::findingsInFolders(IdOnlyReadScan::class, $folders) as $findings) {
                    array_push($found, ...$findings);
                }

                sort($found);

                return $found;
            }
        };
    }
}
