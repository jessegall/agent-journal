<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Param;
use PhpParser\NodeVisitorAbstract;

/**
 * Rewrites a copied model method for its Data class: $this becomes the model's variable, a call of a moved method
 * passes the model first, a member the model keeps is read through the model, and the Data base's builders are called
 * on the Data class itself. A local already named like the model's variable is renamed to $resource.
 */
final class RecordDataRewriter extends NodeVisitorAbstract
{
    /**
     * Marks a variable this rewriter wrote for the model, so it is not renamed again.
     */
    private const string WRITTEN = 'recordDataModel';

    /**
     * The static builders of the two Data bases that a moved body calls on its own class.
     */
    private const array BASE_BUILDERS = [
        'titled',
        'of',
        'from',
    ];

    public function __construct(private readonly RecordDataContext $context) {}

    /**
     * The node with its calls and constants pointed at the Data class or the model.
     */
    #[Override]
    public function enterNode(Node $node): Node|null
    {
        return match (true) {
            $node instanceof MethodCall => $this->movedMethodCallOf($node),
            $node instanceof StaticCall => $this->staticCallOf($node),
            $node instanceof ClassConstFetch => $this->constantOf($node),
            default => null,
        };
    }

    /**
     * The variable named for the model in place of $this, and a clashing local renamed.
     */
    #[Override]
    public function leaveNode(Node $node): Variable|null
    {
        if (! $node instanceof Variable || $node->getAttribute(self::WRITTEN) === true) {
            return null;
        }

        return match ($node->name) {
            'this' => $this->modelVariable(),
            $this->context->variable => new Variable('resource'),
            default => null,
        };
    }

    /**
     * A call of a moved instance method as a static call taking the model first; any other call stays.
     */
    private function movedMethodCallOf(MethodCall $call): Node|null
    {
        $isModelCall = $call->var instanceof Variable && $call->var->name === 'this' && $call->name instanceof Identifier;
        $moved = $isModelCall ? ($this->context->instanceMethods[$call->name->toString()] ?? null) : null;

        if ($moved === null) {
            return null;
        }

        $name = $moved->name->toString();

        if (! $call->isPartialFunctionApplication()) {
            return new StaticCall(new Name('self'), $name, [new Arg($this->modelVariable()), ...$call->args]);
        }

        $parameters = array_map(NodeCopier::copyOf(...), array_slice($moved->params, 0));
        $forwarded = array_map(static fn (Param $parameter): Arg => new Arg(NodeCopier::copyOf($parameter->var)), $parameters);
        $returnType = $moved->returnType === null ? null : NodeCopier::copyOf($moved->returnType);

        return new ArrowFunction([
            'static' => true,
            'params' => $parameters,
            'returnType' => $returnType,
            'expr' => new StaticCall(new Name('self'), $name, [new Arg($this->modelVariable()), ...$forwarded]),
        ]);
    }

    /**
     * A static call on self reaching a member the model keeps, through the model; a Data base builder, on self.
     */
    private function staticCallOf(StaticCall $call): StaticCall|null
    {
        if (! $call->class instanceof Name) {
            return null;
        }

        $class = $call->class->toString();
        $isModelMethod = self::isNamedIn($call->name, $this->context->methods);

        if (in_array(strtolower($class), [
            'self',
            'static',
        ], true) && ! $isModelMethod) {
            $call->class = new FullyQualified($this->context->model);

            return $call;
        }

        $isBuilder = in_array($class, [$this->context->base, $this->context->data], true)
            && self::isNamedIn($call->name, self::BASE_BUILDERS);

        if ($isBuilder) {
            $call->class = new Name('self');

            return $call;
        }

        return null;
    }

    /**
     * A constant the model keeps, read through the model; a moved one stays on self.
     */
    private function constantOf(ClassConstFetch $fetch): ClassConstFetch|null
    {
        $isModelCall = $fetch->class instanceof Name && in_array(strtolower($fetch->class->toString()), [
            'self',
            'static',
        ], true);

        if (! $isModelCall || self::isNamedIn($fetch->name, $this->context->constants)) {
            return null;
        }

        $fetch->class = new FullyQualified($this->context->model);

        return $fetch;
    }

    /**
     * Whether the member is named, not worked out, and its name is one of the names.
     *
     * @param  Node  $name
     * @param  list<string>  $names
     * @return bool
     */
    private static function isNamedIn(Node $name, array $names): bool
    {
        return $name instanceof Identifier && in_array($name->toString(), $names, true);
    }

    /**
     * The variable the moved code reaches the model through.
     */
    private function modelVariable(): Variable
    {
        $variable = new Variable($this->context->variable);

        $variable->setAttribute(self::WRITTEN, true);

        return $variable;
    }
}
