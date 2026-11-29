<?php

declare(strict_types=1);

namespace Tests\Architecture\PhpStan;

use App\Bus\Answers\HandlerAnswer;
use App\Contracts\Events\Event;
use PhpParser\Node;
use PhpParser\Node\Stmt\Return_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\NullType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\VerbosityLevel;

/**
 * A command handler's result matches its command's declared result: a returned command answers by its own result,
 * a HandlerAnswer by the value it carries, and no protocol part, such as an AfterCommit or a decision, stands in the
 * business slot. A void command may discard what it returns.
 *
 * @implements Rule<Return_>
 */
final class HandlerAnswerTypeRule implements Rule
{
    public const string MESSAGE = "%s's result %s does not match its command's declared result %s.";

    public const string PROTOCOL_MESSAGE = "%s returns the protocol part %s as its business result.";

    public function getNodeType(): string
    {
        return Return_::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $declared = HandlerAnswerParts::declaredResult($scope);

        if ($declared === null || $declared->isVoid()->yes() || $declared->isNull()->yes()) {
            return [];
        }

        $returned = $node->expr === null ? new NullType() : $scope->getType($node->expr);
        $method = ($scope->getClassReflection()?->getName() ?? 'handler').'::handle';

        return $this->errorsOf($method, $returned, $declared);
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function errorsOf(string $method, Type $returned, Type $declared): array
    {
        if (new ObjectType(HandlerAnswer::class)->isSuperTypeOf($returned)->yes()) {
            $carried = $returned->getTemplateType(HandlerAnswer::class, 'TResult');

            return $this->businessErrorsOf($method, $carried, $declared);
        }

        $childResult = HandlerAnswerParts::resultOf($returned);

        if ($childResult !== null) {
            return $this->mismatchOf($method, $childResult, $declared);
        }

        $isEvent = new ObjectType(Event::class)->isSuperTypeOf($returned)->yes();

        if ($isEvent && TypeCombinator::containsNull($declared)) {
            return [];
        }

        return $this->businessErrorsOf($method, $returned, $declared);
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function businessErrorsOf(string $method, Type $value, Type $declared): array
    {
        if (HandlerAnswerParts::mayBeProtocolPart($value)) {
            $part = $value->describe(VerbosityLevel::typeOnly());

            return [
                RuleErrorBuilder::message(sprintf(self::PROTOCOL_MESSAGE, $method, $part))
                    ->identifier('handlerAnswer.protocolResult')
                    ->build(),
            ];
        }

        return $this->mismatchOf($method, $value, $declared);
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function mismatchOf(string $method, Type $value, Type $declared): array
    {
        if (! $declared->isSuperTypeOf($value)->no()) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                self::MESSAGE,
                $method,
                $value->describe(VerbosityLevel::typeOnly()),
                $declared->describe(VerbosityLevel::typeOnly()),
            ))
                ->identifier('handlerAnswer.resultType')
                ->build(),
        ];
    }
}
