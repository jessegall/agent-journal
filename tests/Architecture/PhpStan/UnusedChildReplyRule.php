<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Support\Reflector;
use PhpParser\Node;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\Stmt\Expression;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\VerbosityLevel;

/**
 * A command handler yields a child command only when it uses the child's reply or its class declares AtomicChildren:
 * a child whose answer nothing needs runs after the commit instead, as an AfterCommit fact's listener would run it.
 *
 * @implements Rule<Expression>
 */
final class UnusedChildReplyRule implements Rule
{
    public const string MESSAGE = '%s yields %s and never uses its reply: run it after the commit, or mark the handler'
        .' AtomicChildren when it must commit with the handler.';

    public function getNodeType(): string
    {
        return Expression::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->expr instanceof Yield_ || $node->expr->value === null) {
            return [];
        }

        $class = $scope->getClassReflection();

        if ($class === null || ! $class->implementsInterface(CommandHandler::class)) {
            return [];
        }

        $part = $scope->getType($node->expr->value);

        if (! new ObjectType(Command::class)->isSuperTypeOf($part)->yes()) {
            return [];
        }

        if (Reflector::of($class->getName())->hasAttribute(AtomicChildren::class)) {
            return [];
        }

        $child = $part->describe(VerbosityLevel::typeOnly());

        return [
            RuleErrorBuilder::message(sprintf(self::MESSAGE, $class->getName(), $child))
                ->identifier('handlerAnswer.unusedChildReply')
                ->build(),
        ];
    }
}
