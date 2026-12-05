<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Yield_;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ExpressionTypeResolverExtension;
use PHPStan\Type\NullType;
use PHPStan\Type\Type;

/**
 * In a command handler, a yield answers what the bus sends back: a child command's declared result, and null for any
 * other part, an AfterCommit included.
 */
final class HandlerYieldType implements ExpressionTypeResolverExtension
{
    public function getType(Expr $expression, Scope $scope): Type|null
    {
        if (! $expression instanceof Yield_ || $expression->value === null) {
            return null;
        }

        if (HandlerReplyParts::declaredResult($scope) === null) {
            return null;
        }

        $part = $scope->getType($expression->value);
        $childResult = HandlerReplyParts::resultOf($part);

        if ($childResult !== null) {
            return $childResult;
        }

        return HandlerReplyParts::repliesNull($part) ? new NullType() : null;
    }
}
