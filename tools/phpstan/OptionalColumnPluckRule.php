<?php

declare(strict_types=1);

namespace Tools\PHPStan;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * A query of a model that plucks an optional column gives an Option for each record, never the value the column holds.
 *
 * @implements Rule<MethodCall>
 */
final readonly class OptionalColumnPluckRule implements Rule
{
    /**
     * The methods that give one column of the records, by their names in lower case.
     */
    private const array PLUCKING_METHODS = ['pluck', 'textsof'];

    /**
     * The name of the model in the types of a query and of a relation.
     */
    private const array MODEL_TEMPLATES = [
        Builder::class => 'TModel',
        Relation::class => 'TRelatedModel',
    ];

    /**
     * The nodes the rule looks at.
     *
     * @return class-string<MethodCall>
     */
    #[Override]
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    /**
     * The optional column the call plucks; none when its model casts it to no Option.
     *
     * @param  Node  $node
     * @param  Scope  $scope
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $argument = $node->args[0] ?? null;

        if (! $node->name instanceof Identifier || ! $argument instanceof Arg) {
            return [];
        }

        if (! in_array($node->name->toLowerString(), self::PLUCKING_METHODS, true)) {
            return [];
        }

        $modelType = $this->modelTypeOf($scope->getType($node->var));

        if ($modelType === null) {
            return [];
        }

        $errors = [];

        foreach ($scope->getType($argument->value)->getConstantStrings() as $column) {
            $name = $column->getValue();

            if ($this->isOptional($modelType, $name, $scope)) {
                $errors[] = RuleErrorBuilder::message("{$name} is an optional column, so each value comes as an Option.")
                    ->identifier('journal.optionalColumnPluck')
                    ->tip("Write ->toBase()->pluck('{$name}'), which gives what the column holds.")
                    ->build();
            }
        }

        return $errors;
    }

    /**
     * The model whose records the query or relation gives; null for any other object.
     */
    private function modelTypeOf(Type $type): Type|null
    {
        foreach (self::MODEL_TEMPLATES as $class => $template) {
            if (new ObjectType($class)->isSuperTypeOf($type)->yes()) {
                return $type->getTemplateType($class, $template);
            }
        }

        return null;
    }

    /**
     * Whether the model gives the column as an Option.
     */
    private function isOptional(Type $modelType, string $column, Scope $scope): bool
    {
        if (! $modelType->hasInstanceProperty($column)->yes()) {
            return false;
        }

        $columnType = $modelType->getInstanceProperty($column, $scope)->getReadableType();

        return new ObjectType(Option::class)->isSuperTypeOf($columnType)->yes();
    }
}
