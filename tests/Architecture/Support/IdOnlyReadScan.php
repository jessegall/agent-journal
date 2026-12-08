<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The reads in a command handler's handle() of a #[Bind] resolver whose record is then used only for its id, which
 * the command already carries under the bound name. IdOnlyReadsTest reads it, and tools/refactoring/id-only-reads.php
 * replaces each read with the command's id.
 *
 * @implements FileScan<string>
 */
final readonly class IdOnlyReadScan implements FileScan
{
    public function key(): string
    {
        return 'id-only-reads-1';
    }

    /**
     * @return list<string>
     */
    public function resultsIn(ParsedFile $file): array
    {
        return array_map(self::findingOf(...), self::readsIn($file));
    }

    /**
     * Each id-only read of the file: the handler, the read statement, its variable, its id uses and the command's
     * value that holds the id.
     *
     * @return list<array{handler: string, read: Stmt\Expression, variable: string, uses: list<Expr\PropertyFetch>, id: string}>
     */
    public static function readsIn(ParsedFile $file): array
    {
        $reads = [];

        $classes = new NodeFinder()->findInstanceOf($file->statements, Stmt\Class_::class);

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
     * @return list<array{handler: string, read: Stmt\Expression, variable: string, uses: list<Expr\PropertyFetch>, id: string}>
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
                $reads[] = ['handler' => $handler, 'read' => $statement, 'variable' => $variable, 'uses' => $uses, 'id' => $id];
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
        $finder = new NodeFinder();
        $variables = $finder->findInstanceOf($handle->stmts ?? [], Expr\Variable::class);
        $names = array_filter($variables, static fn (Expr\Variable $named) => $named->name === $variable);
        $fetches = $finder->findInstanceOf($handle->stmts ?? [], Expr\PropertyFetch::class);
        $ids = array_filter($fetches, static fn (Expr\PropertyFetch $fetch) => $fetch->var instanceof Expr\Variable
            && $fetch->var->name === $variable && $fetch->name instanceof Node\Identifier && $fetch->name->toString() === 'id');
        $isOnlyForId = $ids !== [] && count($names) === count($ids) + 1;

        return $isOnlyForId ? array_values($ids) : null;
    }
}
