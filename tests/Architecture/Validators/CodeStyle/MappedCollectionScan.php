<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each value built with a list it mapped item by item through a factory that needs only the item, as
 * Class|property|path:line, the property named, or #n for the nth constructor argument; which of those properties
 * hold a #[DataCollectionOf] is asked of the running code afterwards.
 *
 * @extends CodeValidator<string>
 */
final readonly class MappedCollectionScan extends CodeValidator
{
    /**
     * The unwrappers.
     */
    private const array UNWRAPPERS = [
        'all',
        'values',
        'toArray',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'mapped-collection-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];
        $path = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->path);

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $declared) {
            $className = $declared->namespacedName?->toString() ?? '';

            /** @var list<FunctionLike> $functions */
            $functions = NodeIndex::find($declared->stmts, fn (Node $node) => $node instanceof Node\Stmt\ClassMethod);

            foreach ($functions as $function) {
                foreach (self::slotsBuiltIn($function, $className) as [$class, $slot, $value]) {
                    $given = self::followed($value, $function);

                    if (self::isMappedByItem($given)) {
                        $findings[] = "{$class}|{$slot}|{$path}:{$given->getStartLine()}";
                    }
                }
            }
        }

        return array_values(array_unique($findings));
    }

    /**
     * Each value handed to a property of a value built in the function: the keys of an X::from([...]) and the
     * arguments of a new X(...).
     *
     * @param  FunctionLike  $function
     * @param  string  $className
     * @return list<array{string, string, Expr}>
     */
    private static function slotsBuiltIn(FunctionLike $function, string $className): array
    {
        $slots = [];

        foreach (NodeIndex::find($function->getStmts() ?? [], self::isBuild(...)) as $build) {
            /** @var New_|StaticCall $build */
            $class = self::classOf($build, $className);

            $slots = [
                ...$slots,
                ...self::slotsOf($build, $class),
            ];
        }

        return $slots;
    }

    /**
     * @param  New_|StaticCall  $build
     * @param  string  $class
     * @return list<array{string, string, Expr}>
     */
    private static function slotsOf(New_|StaticCall $build, string $class): array
    {
        $arguments = $build->getArgs();

        if ($build instanceof StaticCall) {
            $items = $arguments[0]->value instanceof Array_ ? $arguments[0]->value->items : [];
            $slots = [];

            foreach ($items as $item) {
                if ($item->key instanceof String_) {
                    $slots[] = [
                        $class,
                        $item->key->value,
                        $item->value,
                    ];
                }
            }

            return $slots;
        }

        return array_map(
            fn (Arg $argument, int $index) => [
                $class,
                $argument->name?->toString() ?? '#'.$index,
                $argument->value,
            ],
            $arguments,
            array_keys($arguments),
        );
    }

    /**
     * A variable stands for the value it was given in the same function, when it was given one once.
     */
    private static function followed(Expr $value, FunctionLike $function): Expr
    {
        if (! $value instanceof Variable || ! is_string($value->name)) {
            return $value;
        }

        $name = $value->name;

        $assignments = NodeIndex::find(
            $function->getStmts() ?? [],
            fn (Node $node) => $node instanceof Assign && $node->var instanceof Variable && $node->var->name === $name,
        );

        $assignment = count($assignments) === 1 ? $assignments[0] : null;

        if ($assignment instanceof Assign) {
            return $assignment->expr;
        }

        return $value;
    }

    /**
     * array_map(Y::from(...), $items), $items->map(fn ($item) => Y::fromX($item)) or Y::collect($items), perhaps
     * wrapped in array_values() or followed by ->all(), ->values() or ->toArray().
     */
    private static function isMappedByItem(Expr $value): bool
    {
        $value = self::unwrapped($value);

        if ($value instanceof StaticCall && self::isNamed($value, 'collect') && ! $value->isPartialFunctionApplication()) {
            return $value->class instanceof Name && count($value->getArgs()) === 1;
        }

        if ($value instanceof FuncCall && $value->name instanceof Name && $value->name->toString() === 'array_map') {
            return ! $value->isPartialFunctionApplication() && self::isItemFactory($value->getArgs()[0]->value);
        }

        if ($value instanceof MethodCall && self::isNamed($value, 'map') && ! $value->isPartialFunctionApplication()) {
            return count($value->getArgs()) === 1 && self::isItemFactory($value->getArgs()[0]->value);
        }

        return false;
    }

    /**
     * @param  Expr  $value
     * @return Expr
     */
    private static function unwrapped(Expr $value): Expr
    {
        while (true) {
            $isArrayValues = $value instanceof FuncCall && $value->name instanceof Name
                && $value->name->toString() === 'array_values' && ! $value->isPartialFunctionApplication();

            $isUnwrapper = $value instanceof MethodCall && $value->name instanceof Identifier
                && in_array($value->name->toString(), self::UNWRAPPERS, true);

            if (! $isArrayValues && ! $isUnwrapper) {
                return $value;
            }

            $value = $isArrayValues ? $value->getArgs()[0]->value : $value->var;
        }
    }

    /**
     * Y::fromX(...), or a closure that hands only its own parameters to a static factory.
     */
    private static function isItemFactory(Expr $callback): bool
    {
        if ($callback instanceof StaticCall) {
            return $callback->isPartialFunctionApplication() && $callback->class instanceof Name && self::isFactory($callback);
        }

        if (! $callback instanceof ArrowFunction && ! $callback instanceof Closure) {
            return false;
        }

        if ($callback instanceof Closure && $callback->uses !== []) {
            return false;
        }

        $body = self::bodyOf($callback);
        $parameters = array_map(self::parameterName(...), $callback->params);

        if (! $body instanceof StaticCall || ! $body->class instanceof Name || ! self::isFactory($body)) {
            return false;
        }

        $handed = array_map(self::handedName(...), $body->getArgs());

        return $handed !== [] && array_diff($handed, $parameters) === [];
    }

    /**
     * @param  ArrowFunction|Closure  $callback
     * @return Expr|null
     */
    private static function bodyOf(ArrowFunction|Closure $callback): Expr|null
    {
        if ($callback instanceof ArrowFunction) {
            return $callback->expr;
        }

        $statements = $callback->stmts;

        if (count($statements) === 1 && $statements[0] instanceof Return_) {
            return $statements[0]->expr;
        }

        return null;
    }

    /**
     * @param  StaticCall  $call
     * @return bool
     */
    private static function isFactory(StaticCall $call): bool
    {
        return $call->name instanceof Identifier && str_starts_with($call->name->toString(), 'from');
    }

    /**
     * @param  StaticCall|MethodCall  $call
     * @param  string  $name
     * @return bool
     */
    private static function isNamed(StaticCall|MethodCall $call, string $name): bool
    {
        return $call->name instanceof Identifier && $call->name->toString() === $name;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isBuild(Node $node): bool
    {
        if ($node instanceof New_) {
            return $node->class instanceof Name;
        }

        $isFrom = $node instanceof StaticCall && self::isNamed($node, 'from') && $node->class instanceof Name;

        return $isFrom && ! $node->isPartialFunctionApplication() && count($node->getArgs()) === 1;
    }

    /**
     * The class built, self and static read as the class the call is written in.
     */
    private static function classOf(New_|StaticCall $build, string $className): string
    {
        $name = $build->class instanceof Name ? $build->class->toString() : '';

        if (in_array($name, ['self', 'static'], true)) {
            return $className;
        }

        return $name;
    }

    /**
     * @param  Node\Param  $parameter
     * @return string
     */
    private static function parameterName(Node\Param $parameter): string
    {
        if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
            return $parameter->var->name;
        }

        return '';
    }

    /**
     * @param  Arg  $argument
     * @return string
     */
    private static function handedName(Arg $argument): string
    {
        $value = $argument->value;

        if ($value instanceof Variable && is_string($value->name)) {
            return $value->name;
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
