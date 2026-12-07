<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Expr\YieldFrom;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Expression;

enum HandlerStepType
{
    case CommandRead;
    case ResolverRead;
    case DiscardedResult;
    case Assignment;
    case Boundary;

    public static function of(Stmt $statement, string $command): self
    {
        if (! $statement instanceof Expression) {
            return self::Boundary;
        }

        $expression = $statement->expr;

        return match (true) {
            $expression instanceof Assign => self::ofAssignment($expression->expr, $command),
            $expression instanceof AssignOp, $expression instanceof AssignRef => self::Assignment,
            $expression instanceof Throw_,
            $expression instanceof Yield_,
            $expression instanceof YieldFrom => self::Boundary,
            default => self::DiscardedResult,
        };
    }

    private static function ofAssignment(Expr $source, string $command): self
    {
        return match (true) {
            $source instanceof Yield_, $source instanceof YieldFrom => self::Boundary,
            self::readsCommand($source, $command) => self::CommandRead,
            self::readsResolver($source) => self::ResolverRead,
            default => self::Assignment,
        };
    }

    private static function readsCommand(Expr $source, string $command): bool
    {
        if ($source instanceof Variable) {
            return false;
        }

        while ($source instanceof PropertyFetch || $source instanceof MethodCall
            || $source instanceof NullsafePropertyFetch || $source instanceof NullsafeMethodCall
            || $source instanceof ArrayDimFetch) {
            $source = $source->var;
        }

        return $source instanceof Variable && $source->name === $command;
    }

    private static function readsResolver(Expr $source): bool
    {
        return ($source instanceof MethodCall || $source instanceof NullsafeMethodCall)
            && $source->name instanceof Identifier
            && $source->name->toLowerString() === 'resolve'
            && $source->args === [];
    }
}
