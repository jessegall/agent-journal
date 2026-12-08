<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\ElseIf_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\If_;
use PhpParser\Node\Stmt\Return_;
use PhpParser\Node\Stmt\While_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every call a class makes on a class it uses (an injected property or a named class) that is handed a model or a
 * value read from one, and whose answer decides: it stands in a condition, is returned as a yes or no, or is a check
 * whose answer is dropped because it refuses. HandlerDecisionsTest reads it to find a handler that hands a decision on.
 *
 * @implements FileScan<array{class: string, line: int, type: string, method: string}>
 */
final readonly class HandlerCallScan implements FileScan
{
    private const array SELF_REFERENCES = ['self', 'static', 'parent'];

    /**
     * The names a check that refuses goes by.
     */
    private const string CHECK_NAMES = '/^(assert|validate|check|ensure|require)([A-Z]|$)/';

    public function key(): string
    {
        return 'handler-decision-calls-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $found = [];

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            $context = new HandlerCallContext($class->namespacedName?->toString() ?? '', self::injectedTypes($class));

            foreach ($class->getMethods() as $method) {
                array_push($found, ...self::decisionsIn($method, $context, $finder));
            }
        }

        return $found;
    }

    /**
     * @return list<array{class: string, line: int, type: string, method: string}>
     */
    private static function decisionsIn(ClassMethod $method, HandlerCallContext $context, NodeFinder $finder): array
    {
        $models = self::modelVariables($method, $context, $finder);
        $decisions = [];

        foreach (self::decidingCalls($method, $finder) as $call) {
            $type = self::receiverOf($call, $context);

            $isNamedCallOnUsedClass = $type !== null && $call->name instanceof Identifier;

            if ($isNamedCallOnUsedClass && self::isHandedModel($call, $models)) {
                $decisions[] = [
                    'class' => $context->class,
                    'line' => $call->getStartLine(),
                    'type' => $type,
                    'method' => $call->name->toString(),
                ];
            }
        }

        return $decisions;
    }

    /**
     * The calls whose answer decides: in a condition, returned from a method that answers a yes or no, or standing
     * alone as a statement, as a check that refuses does.
     *
     * @return list<MethodCall|StaticCall>
     */
    private static function decidingCalls(ClassMethod $method, NodeFinder $finder): array
    {
        $expressions = [];

        foreach ($finder->find(self::bodyOf($method), self::isDecidingNode(...)) as $node) {
            $expressions[] = self::decidingExpressionOf($node, $method);
        }

        $calls = [];

        foreach (array_filter($expressions) as $expression) {
            array_push($calls, ...self::callsWithin($expression, $finder));
        }

        return $calls;
    }

    private static function isDecidingNode(Node $node): bool
    {
        return $node instanceof If_ || $node instanceof ElseIf_ || $node instanceof While_ || $node instanceof Ternary
            || $node instanceof Match_ || $node instanceof Return_ || $node instanceof Expression;
    }

    private static function decidingExpressionOf(Node $node, ClassMethod $method): Expr|null
    {
        return match (true) {
            $node instanceof If_, $node instanceof ElseIf_, $node instanceof While_, $node instanceof Ternary => $node->cond,
            $node instanceof Match_ => $node->cond,
            $node instanceof Return_ => self::returnsBool($method) ? $node->expr : null,
            $node instanceof Expression => self::isRefusingCheck($node->expr) ? $node->expr : null,
            default => null,
        };
    }

    private static function returnsBool(ClassMethod $method): bool
    {
        return $method->returnType instanceof Identifier && $method->returnType->toLowerString() === 'bool';
    }

    /**
     * Whether the expression is a call named as a check that refuses, whose answer is dropped.
     */
    private static function isRefusingCheck(Expr $expression): bool
    {
        $isCall = $expression instanceof MethodCall || $expression instanceof StaticCall;

        return $isCall && $expression->name instanceof Identifier
            && preg_match(self::CHECK_NAMES, $expression->name->toString()) === 1;
    }

    private static function isBareCall(Node $expression): bool
    {
        return $expression instanceof MethodCall || $expression instanceof StaticCall;
    }

    /**
     * The expression itself when it is a call, and every call inside it.
     *
     * @return list<MethodCall|StaticCall>
     */
    private static function callsWithin(Expr $expression, NodeFinder $finder): array
    {
        $calls = [
            ...$finder->findInstanceOf([$expression], MethodCall::class),
            ...$finder->findInstanceOf([$expression], StaticCall::class),
        ];

        return array_values($calls);
    }

    /**
     * The class the call goes to: the type of the injected property it is made on, or the named class of a static call.
     */
    private static function receiverOf(MethodCall|StaticCall $call, HandlerCallContext $context): string|null
    {
        if ($call instanceof StaticCall) {
            $isNamed = $call->class instanceof Name && ! in_array($call->class->toLowerString(), self::SELF_REFERENCES, true);

            return $isNamed ? $call->class->toString() : null;
        }

        return self::injectedTypeOf($call->var, $context);
    }

    private static function injectedTypeOf(Expr $receiver, HandlerCallContext $context): string|null
    {
        $isThisProperty = $receiver instanceof PropertyFetch && $receiver->var instanceof Variable
            && $receiver->var->name === 'this' && $receiver->name instanceof Identifier;

        return $isThisProperty ? $context->typeOf($receiver->name->toString()) : null;
    }

    /**
     * Whether an argument of the call is a model or a value read from one.
     *
     * @param  array<string, true>  $models
     */
    private static function isHandedModel(MethodCall|StaticCall $call, array $models): bool
    {
        foreach ($call->getArgs() as $argument) {
            if (self::isModelValue($argument->value, $models)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the expression is a model variable, or a property or a method answer read through one.
     *
     * @param  array<string, true>  $models
     */
    private static function isModelValue(Expr $expression, array $models): bool
    {
        if ($expression instanceof Variable) {
            return is_string($expression->name) && isset($models[$expression->name]);
        }

        $isRead = $expression instanceof PropertyFetch || $expression instanceof NullsafePropertyFetch
            || $expression instanceof MethodCall || $expression instanceof NullsafeMethodCall;

        return $isRead && self::isModelValue($expression->var, $models);
    }

    /**
     * The variables of the method that hold a model: a parameter typed as a model, or a variable given a model read
     * through a resolver or through another model variable.
     *
     * @return array<string, true>
     */
    private static function modelVariables(ClassMethod $method, HandlerCallContext $context, NodeFinder $finder): array
    {
        $models = [];

        foreach ($method->params as $parameter) {
            $isNamedVariable = $parameter->var instanceof Variable && is_string($parameter->var->name);

            if ($isNamedVariable && self::isModelType($parameter->type)) {
                $models[$parameter->var->name] = true;
            }
        }

        foreach ($finder->findInstanceOf(self::bodyOf($method), Assign::class) as $assign) {
            $isNamed = $assign->var instanceof Variable && is_string($assign->var->name);

            if ($isNamed && self::holdsModel($assign->expr, $context, $models)) {
                $models[$assign->var->name] = true;
            }
        }

        return $models;
    }

    /**
     * Whether the value is read through a resolver, or through a model variable.
     *
     * @param  array<string, true>  $models
     */
    private static function holdsModel(Expr $value, HandlerCallContext $context, array $models): bool
    {
        if (self::isModelValue($value, $models)) {
            return true;
        }

        $calls = new NodeFinder()->find([$value], self::isBareCall(...));

        return array_any($calls, static fn (Node $call) => self::isResolverCall($call, $context));
    }

    private static function isResolverCall(Node $call, HandlerCallContext $context): bool
    {
        $type = match (true) {
            $call instanceof StaticCall && $call->class instanceof Name => $call->class->toString(),
            $call instanceof MethodCall => self::injectedTypeOf($call->var, $context),
            default => null,
        };

        return $type !== null && Reflector::exists($type) && Reflector::extendsType($type, Resolver::class);
    }

    /**
     * The statements of the method; an abstract method has none.
     *
     * @return list<Node\Stmt>
     */
    private static function bodyOf(ClassMethod $method): array
    {
        return array_values($method->stmts ?? []);
    }

    private static function isModelType(Node|null $type): bool
    {
        $name = $type instanceof Name ? $type->toString() : null;

        return $name !== null && Reflector::exists($name) && Reflector::extendsType($name, Model::class);
    }

    /**
     * The class type of each property the constructor promotes, by property name.
     *
     * @return array<string, string>
     */
    private static function injectedTypes(Class_ $class): array
    {
        $constructor = $class->getMethod('__construct');
        $types = [];

        if ($constructor === null) {
            return [];
        }

        foreach ($constructor->params as $parameter) {
            $isPromoted = $parameter->flags !== 0 && $parameter->var instanceof Variable && is_string($parameter->var->name);

            if ($isPromoted && $parameter->type instanceof Name) {
                $types[$parameter->var->name] = $parameter->type->toString();
            }
        }

        return $types;
    }
}
