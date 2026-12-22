<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Bus\Attributes\SeparateCommands;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Reads the commands a method sends in its own body, outside any branch, in order: each with its class, the variable
 * its result goes to and the record id it is about.
 */
final class CommandRunReader
{
    /**
     * Each command the method sends outside a branch, in order; none for a method marked #[SeparateCommands].
     *
     * @param  ClassMethod  $method
     * @return list<array{line: int, command: string, result: string, about: string, reads: list<string>}>
     */
    public static function commandsOf(ClassMethod $method): array
    {
        if (self::isMarkedSeparate($method)) {
            return [];
        }

        $commands = [];

        foreach ($method->stmts ?? [] as $statement) {
            $command = self::commandOf($statement);

            if ($command !== null) {
                $commands[] = $command;
            }
        }

        return $commands;
    }

    /**
     * The command the statement sends, or none.
     *
     * @param  Stmt  $statement
     * @return array{line: int, command: string, result: string, about: string, reads: list<string>}|null
     */
    private static function commandOf(Stmt $statement): array|null
    {
        $expression = match (true) {
            $statement instanceof Expression => $statement->expr,
            $statement instanceof Return_ => $statement->expr,
            default => null,
        };

        $result = '';

        if (
            $expression instanceof Assign
            && $expression->var instanceof Variable
            && is_string($expression->var->name)
        ) {
            $result = $expression->var->name;
            $expression = $expression->expr;
        }

        $new = self::sentCommandOf($expression);

        if ($new === null) {
            return null;
        }

        $first = $new->args[0] ?? null;
        $recordId = $first instanceof Arg ? self::idKeyOf($first->value) : '';

        return [
            'line' => $statement->getStartLine(),
            'command' => $new->class instanceof Name ? self::fullNameOf($new->class) : '',
            'result' => $result,
            'about' => $recordId,
            'reads' => self::variablesIn($new->args),
        ];
    }

    /**
     * The new XCommand(...) that a dispatch(...) call sends, or none.
     */
    private static function sentCommandOf(Expr|null $expression = null): New_|null
    {
        $isDispatch = $expression instanceof MethodCall && $expression->name instanceof Identifier
            && $expression->name->toString() === 'dispatch' && count($expression->args) === 1 && $expression->args[0] instanceof Arg;

        $new = $isDispatch ? $expression->args[0]->value : null;
        $isCommand = $new instanceof New_ && $new->class instanceof Name && str_ends_with($new->class->toString(), 'Command');

        if ($isCommand) {
            return $new;
        }

        return null;
    }

    /**
     * A key for a value that names a record by its id, such as $task->id, $taskId or $actor->actorId(); empty for any
     * other value.
     */
    private static function idKeyOf(Expr $value): string
    {
        if ($value instanceof Variable && is_string($value->name) && str_ends_with($value->name, 'Id')) {
            return '$'.$value->name;
        }

        $isIdProperty = $value instanceof PropertyFetch
            && $value->var instanceof Variable
            && is_string($value->var->name)
            && $value->name instanceof Identifier && in_array($value->name->toString(), ['id', 'actor_id'], true);

        if ($isIdProperty) {
            return '$'.$value->var->name.'->'.$value->name->toString();
        }

        $isKey = $value instanceof MethodCall && $value->var instanceof Variable && is_string($value->var->name)
            && $value->name instanceof Identifier && in_array($value->name->toString(), IdParameterReader::ID_METHODS, true);

        if ($isKey) {
            return '$'.$value->var->name.'->'.$value->name->toString().'()';
        }

        return '';
    }

    /**
     * The names of the variables the arguments read.
     *
     * @param  array<Node>  $arguments
     * @return list<string>
     */
    private static function variablesIn(array $arguments): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($arguments, Variable::class) as $variable) {
            if (is_string($variable->name)) {
                $names[] = $variable->name;
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Whether the method carries #[SeparateCommands].
     */
    private static function isMarkedSeparate(ClassMethod $method): bool
    {
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (self::fullNameOf($attribute->name) === SeparateCommands::class) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The full name a name stands for, also in a tree that keeps names as written.
     */
    private static function fullNameOf(Name|Expr $name): string
    {
        if (! $name instanceof Name) {
            return '';
        }

        $resolved = $name->getAttribute('resolvedName', $name);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return $name->toString();
    }
}
