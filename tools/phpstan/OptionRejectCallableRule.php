<?php

declare(strict_types=1);

namespace Tools\PHPStan;

use Override;
use PhpOption\Option;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * Finds callable predicates passed as values to an Option.
 *
 * @implements Rule<MethodCall>
 */
final readonly class OptionRejectCallableRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $argument = $node->args[0] ?? null;

        if (! $node->name instanceof Identifier || $node->name->toLowerString() !== 'reject'
            || ! $argument instanceof Arg
            || ! new ObjectType(Option::class)->isSuperTypeOf($scope->getType($node->var))->yes()
            || ! $scope->getType($argument->value)->isCallable()->yes()) {
            return [];
        }

        return [RuleErrorBuilder::message('Option reject compares its argument. Use filterNot() for a predicate.')
            ->identifier('journal.optionRejectCallable')->build()];
    }
}
