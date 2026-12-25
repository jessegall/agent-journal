<?php

declare(strict_types=1);

namespace Tools\PHPStan;

use Illuminate\Support\Enumerable;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * A function of PHP handed whole to a collection, such as map(trim(...)), gets the key as its second argument.
 *
 * @implements Rule<MethodCall>
 */
final readonly class KeyedCallableRule implements Rule
{
    /**
     * The methods of a collection that hand over the key after the value.
     */
    private const array KEYED_METHODS = [
        'each', 'every', 'filter', 'first', 'flatmap', 'groupby', 'keyby', 'last', 'map', 'mapwithkeys', 'partition',
        'reject', 'some', 'sortby', 'sortbydesc', 'transform', 'unique',
    ];

    /**
     * Those that try once more without the key when the function takes one argument.
     */
    private const array FORGIVING_METHODS = ['flatmap', 'map', 'transform'];

    public function __construct(private ReflectionProvider $reflections) {}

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
     * The function that would get the key; none when it can take what it is given.
     *
     * @param  Node  $node
     * @param  Scope  $scope
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $method = $node->name instanceof Identifier ? $node->name->toLowerString() : '';

        if (! in_array($method, self::KEYED_METHODS, true)) {
            return [];
        }

        $argument = $node->args[0] ?? null;
        $function = $argument instanceof Arg ? $argument->value : null;

        if (! $function instanceof FuncCall || ! $function->name instanceof Name || ! $function->isFirstClassCallable()) {
            return [];
        }

        $isCollection = new ObjectType(Enumerable::class)->isSuperTypeOf($scope->getType($node->var))->yes();

        if (! $isCollection || ! $this->breaksOnKey($function->name, $scope, $method)) {
            return [];
        }

        $name = $function->name->toString();

        return [
            RuleErrorBuilder::message("{$name}(...) gets the key of the collection as its second argument.")
                ->identifier('journal.keyedCallable')
                ->tip("Write {$name}(?), which takes the value alone.")
                ->build(),
        ];
    }

    /**
     * Whether the function is one of PHP itself that takes the key for something else, or fails on it.
     */
    private function breaksOnKey(Name $name, Scope $scope, string $method): bool
    {
        if (! $this->reflections->hasFunction($name, $scope)) {
            return false;
        }

        $function = $this->reflections->getFunction($name, $scope);

        if (! $function->isBuiltin()) {
            return false;
        }

        $counts = array_map(static fn ($variant): int => count($variant->getParameters()), $function->getVariants());

        return max($counts) > 1 || ! in_array($method, self::FORGIVING_METHODS, true);
    }
}
