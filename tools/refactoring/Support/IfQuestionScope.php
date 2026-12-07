<?php

declare(strict_types=1);

namespace Tools\Refactoring;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Support\DeclaredTypeReader;

final readonly class IfQuestionScope
{
    /** @param array<string, string> $parameters */
    private function __construct(
        public Stmt\ClassLike $class,
        public bool $isStatic,
        public array $parameters,
    ) {}

    public static function for(Expr $condition): self|null
    {
        $class = DeclaredTypeReader::enclosing($condition, Stmt\ClassLike::class);
        $method = DeclaredTypeReader::enclosing($condition, Stmt\ClassMethod::class);
        $function = DeclaredTypeReader::enclosing($condition, FunctionLike::class);

        if ($class === null || $method === null || $function === null || self::mustStayInPlace($condition)) {
            return null;
        }

        $parameters = self::parametersOf($condition, $function);

        return $parameters === null ? null : new self($class, self::isStatic($condition, $method), $parameters);
    }

    /** @return array<string, string>|null */
    private static function parametersOf(Expr $condition, FunctionLike $function): array|null
    {
        $parameters = [];
        $variables = new NodeFinder()->findInstanceOf([$condition], Expr\Variable::class);

        foreach ($variables as $variable) {
            $name = $variable->name;

            if (! is_string($name)) {
                return null;
            }

            if ($name === 'this' || isset($parameters[$name])) {
                continue;
            }

            $type = self::typeOf($variable, $function);

            if ($type === null) {
                return null;
            }

            $parameters[$name] = $type;
        }

        return $parameters;
    }

    private static function typeOf(Expr\Variable $variable, FunctionLike $function): string|null
    {
        $name = $variable->name;
        $type = null;

        foreach ($function->getParams() as $parameter) {
            if ($parameter->var instanceof Expr\Variable && $parameter->var->name === $name && $parameter->type !== null) {
                $type = new Standard()->prettyPrint([$parameter->type]);
            }
        }

        foreach ($function->getStmts() ?? [] as $statement) {
            if ($statement->getEndFilePos() >= $variable->getStartFilePos()) {
                break;
            }

            if ($statement instanceof Stmt\Expression && $statement->expr instanceof Expr\Assign
                && $statement->expr->var instanceof Expr\Variable && $statement->expr->var->name === $name) {
                $type = self::assignedType($statement->expr->expr);
            }

            if (is_string($name) && $type !== null && $type !== 'null' && $statement instanceof Stmt\If_ && self::rejectsNull($statement, $name)) {
                $type = self::withoutNull($type);
            }
        }

        return $type;
    }

    private static function rejectsNull(Stmt\If_ $guard, string $variable): bool
    {
        $condition = $guard->cond;
        $first = $guard->stmts[0] ?? null;
        $exits = $first instanceof Stmt\Return_
            || ($first instanceof Stmt\Expression && $first->expr instanceof Expr\Throw_);

        return count($guard->stmts) === 1 && $exits && $guard->else === null && $guard->elseifs === []
            && $condition instanceof Expr\BinaryOp\Identical && $condition->left instanceof Expr\Variable
            && $condition->left->name === $variable && $condition->right instanceof Expr\ConstFetch
            && $condition->right->name->toLowerString() === 'null';
    }

    private static function withoutNull(string $type): string
    {
        if (str_starts_with($type, '?')) {
            return substr($type, 1);
        }

        return implode('|', array_diff(explode('|', $type), ['null']));
    }

    private static function assignedType(Expr $value): string|null
    {
        return match (true) {
            $value instanceof Expr\New_ && $value->class instanceof Name => new Standard()->prettyPrint([$value->class]),
            $value instanceof Expr\Array_ => 'array',
            $value instanceof Node\Scalar\String_ => 'string',
            $value instanceof Node\Scalar\Int_ => 'int',
            $value instanceof Node\Scalar\Float_ => 'float',
            $value instanceof Expr\ConstFetch && in_array($value->name->toLowerString(), ['true', 'false'], true) => 'bool',
            default => null,
        };
    }

    private static function isStatic(Expr $condition, Stmt\ClassMethod $method): bool
    {
        for ($enclosing = $condition->getAttribute('parent'); $enclosing instanceof Node; $enclosing = $enclosing->getAttribute('parent')) {
            if ($enclosing === $method) {
                return $method->isStatic();
            }

            if (($enclosing instanceof Expr\Closure || $enclosing instanceof Expr\ArrowFunction) && $enclosing->static) {
                return true;
            }
        }

        return false;
    }

    private static function mustStayInPlace(Expr $condition): bool
    {
        return new NodeFinder()->findFirst([$condition], self::isScopeSensitive(...)) !== null;
    }

    private static function isScopeSensitive(Node $node): bool
    {
        return $node instanceof Expr\Assign
            || $node instanceof Expr\AssignOp
            || $node instanceof Expr\AssignRef
            || $node instanceof Expr\Closure
            || $node instanceof Expr\ArrowFunction
            || $node instanceof Expr\Eval_
            || $node instanceof Expr\Yield_
            || $node instanceof Expr\YieldFrom
            || $node instanceof Expr\PreInc
            || $node instanceof Expr\PostInc
            || $node instanceof Expr\PreDec
            || $node instanceof Expr\PostDec
            || $node instanceof Node\Scalar\MagicConst
            || $node instanceof Expr\Include_
            || ($node instanceof Expr\FuncCall && self::hasScopeSensitiveArguments($node));
    }

    private static function hasScopeSensitiveArguments(Expr\FuncCall $call): bool
    {
        if (! $call->name instanceof Name) {
            return true;
        }

        $function = strtolower($call->name->getLast());

        if (in_array($function, ['compact', 'get_defined_vars', 'func_get_arg', 'func_get_args', 'func_num_args'], true)) {
            return true;
        }

        if (! function_exists($function)) {
            return true;
        }

        $signature = new \ReflectionFunction($function);
        $parameters = $signature->getParameters();

        foreach ($call->args as $index => $argument) {
            if (! $argument instanceof Node\Arg || $argument->unpack || $argument->name !== null) {
                return true;
            }

            if (($parameters[$index] ?? null)?->isPassedByReference()) {
                return true;
            }
        }

        return false;
    }
}
