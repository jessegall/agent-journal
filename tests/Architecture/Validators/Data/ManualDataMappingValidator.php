<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Options\Option;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DeclaredTypeReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Items mapped into a Data class by hand, one at a time, where Laravel Data makes them itself: a Data factory handed to
 * map() or array_map(), a closure that only builds a Data item from its argument, or a loop that only adds one built
 * from its item. Each fault is "line<TAB>fault"; a domain's tests are left out.
 *
 * @extends CodeValidator<string>
 */
final readonly class ManualDataMappingValidator extends CodeValidator
{
    /**
     * The endings of a class name that make it a Laravel Data class: a Data or a Resource.
     */
    private const string DATA_CLASS_NAME = '/(Data|Resource)$/';

    /**
     * The names that stand for the class the code is written in.
     */
    private const array PROJECT_CLASS_NAMES = ['self', 'static'];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'manual-data-mapping:3';
    }

    /**
     * Every folder of the domains.
     *
     * @return list<string>
     */
    #[Override]
    public function alsoReads(): array
    {
        return [base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch('#(^|/)domain/(?:Core/)?[^/]+/tests/#', $file->path) === 1) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $className = $class->name === null ? '' : $class->name->toString();

            array_push(
                $faults,
                ...self::mappedCallbacksIn($class, $className),
                ...self::mappingLoopsIn($class, $className),
            );
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Hand the items to the Data class: give it a from<Type> factory, then pass them to XData::collect() or '
            .'a #[DataCollectionOf] property and let Laravel Data make each one.';
    }

    /**
     * The map() and array_map() calls whose callback only makes a Data item from the item it is given.
     *
     * @param  Class_  $class
     * @param  string  $className
     * @return list<string>
     */
    private static function mappedCallbacksIn(Class_ $class, string $className): array
    {
        $faults = [];

        foreach (NodeIndex::find([$class], self::isMapCall(...)) as $call) {
            $callback = self::callbackOf($call);
            $dataClass = $callback === null ? null : self::dataClassBuiltBy($callback, $class, $className);

            if ($dataClass !== null) {
                $faults[] = self::faultAt($call, "maps items into {$dataClass} by hand");
            }
        }

        return $faults;
    }

    /**
     * The loops whose only statement adds a Data item made from the loop's own key or value.
     *
     * @param  Class_  $class
     * @param  string  $className
     * @return list<string>
     */
    private static function mappingLoopsIn(Class_ $class, string $className): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf([$class], Foreach_::class) as $loop) {
            $built = self::onlyAppendedValue($loop);
            $loopNames = self::loopVariableNames($loop);
            $dataClass = $built === null ? null : self::dataClassMadeFrom($built, $loopNames, $className);

            if ($dataClass !== null) {
                $faults[] = self::faultAt($loop, "fills a list of {$dataClass} by hand");
            }
        }

        return $faults;
    }

    /**
     * Whether the node is a call of array_map() or a map() method.
     */
    private static function isMapCall(Node $node): bool
    {
        $isArrayMap = $node instanceof FuncCall && $node->name instanceof Name && $node->name->toString() === 'array_map';

        return $isArrayMap || (self::isMapMethod($node) && ! self::holdsOneValue($node->var));
    }

    /**
     * Whether the node is a call of a map() method.
     *
     * @param  Node  $node
     *
     * @phpstan-assert-if-true MethodCall $node
     *
     * @return bool
     */
    private static function isMapMethod(Node $node): bool
    {
        return $node instanceof MethodCall && $node->name instanceof Node\Identifier && $node->name->name === 'map';
    }

    /**
     * Whether the expression is an Option, whose map() makes one value and no list: again an Option.
     */
    private static function holdsOneValue(Expr $receiver): bool
    {
        if (self::isMapMethod($receiver)) {
            return self::holdsOneValue($receiver->var);
        }

        $types = new DeclaredTypeReader(static fn () => null)->typesOf($receiver);

        return array_any($types, ParsedFile::matchesType(?, Option::class));
    }

    /**
     * The callback a map call is handed: the first argument of array_map() or of map().
     */
    private static function callbackOf(Node $call): Expr|null
    {
        if (! $call instanceof FuncCall && ! $call instanceof MethodCall) {
            return null;
        }

        if ($call->isPartialFunctionApplication() || $call->getArgs() === []) {
            return null;
        }

        return $call->getArgs()[0]->value;
    }

    /**
     * The Data class a callback only makes an item of: a Data factory handed as a callable, or a closure whose one
     * expression builds a Data item from its parameters alone. A callable of the class's own method that gives back
     * anything but the class, such as a name, makes no item.
     */
    private static function dataClassBuiltBy(Expr $callback, Class_ $class, string $className): string|null
    {
        if ($callback instanceof StaticCall && $callback->isPartialFunctionApplication()) {
            $takesMoreThanItem = array_any(
                $callback->args,
                static fn (Node $argument): bool => $argument instanceof Node\Arg,
            );

            if ($takesMoreThanItem) {
                return null;
            }

            $isLocalFunction = self::isProjectClass($callback->class) && ! self::givesBackSameClass($class, $callback);

            if ($isLocalFunction) {
                return null;
            }

            return self::dataClassNamed($callback->class, $className);
        }

        if (! $callback instanceof ArrowFunction && ! $callback instanceof Closure) {
            return null;
        }

        $body = self::onlyExpressionOf($callback);
        $parameterNames = [];

        foreach ($callback->params as $parameter) {
            if ($parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $parameterNames[] = $parameter->var->name;
            }
        }

        if ($body === null) {
            return null;
        }

        return self::dataClassMadeFrom($body, $parameterNames, $className);
    }

    /**
     * The one expression a closure gives back: an arrow function's, or a closure's single return.
     */
    private static function onlyExpressionOf(ArrowFunction|Closure $callback): Expr|null
    {
        if ($callback instanceof ArrowFunction) {
            return $callback->expr;
        }

        $statements = $callback->stmts;
        $onlyReturn = count($statements) === 1 && $statements[0] instanceof Return_ ? $statements[0] : null;

        return $onlyReturn?->expr;
    }

    /**
     * The value a loop's only statement adds to a list, as $list[] = value; none for any other loop.
     */
    private static function onlyAppendedValue(Foreach_ $loop): Expr|null
    {
        $statements = $loop->stmts;
        $isOneStatement = count($statements) === 1 && $statements[0] instanceof Expression;

        if (! $isOneStatement) {
            return null;
        }

        $assign = $statements[0]->expr;
        $isAppend = $assign instanceof Assign && $assign->var instanceof ArrayDimFetch && $assign->var->dim === null;

        if ($isAppend) {
            return $assign->expr;
        }

        return null;
    }

    /**
     * The names of a loop's key and value variables.
     *
     * @param  Foreach_  $loop
     * @return list<string>
     */
    private static function loopVariableNames(Foreach_ $loop): array
    {
        $names = [];

        foreach ([$loop->keyVar, $loop->valueVar] as $variable) {
            if ($variable instanceof Variable && is_string($variable->name)) {
                $names[] = $variable->name;
            }
        }

        return $names;
    }

    /**
     * The Data class an expression builds an item of, with nothing but the given variables as its arguments.
     *
     * @param  Expr  $expression
     * @param  list<string>  $names
     * @param  string  $className
     * @return string|null
     */
    private static function dataClassMadeFrom(Expr $expression, array $names, string $className): string|null
    {
        if (! $expression instanceof StaticCall && ! $expression instanceof New_) {
            return null;
        }

        if ($expression->args === []) {
            return null;
        }

        foreach ($expression->getArgs() as $argument) {
            $isGivenVariable = $argument->value instanceof Variable && in_array($argument->value->name, $names, true);

            if (! $isGivenVariable) {
                return null;
            }
        }

        return self::dataClassNamed($expression->class, $className);
    }

    /**
     * The name of the Data class a class reference names, the enclosing class for self or static; none for any other.
     */
    private static function dataClassNamed(Node $class, string $className): string|null
    {
        if (! $class instanceof Name) {
            return null;
        }

        $name = in_array($class->toLowerString(), self::PROJECT_CLASS_NAMES, true) ? $className : $class->getLast();

        if (self::regexMatch(self::DATA_CLASS_NAME, $name) === 1) {
            return $name;
        }

        return null;
    }

    /**
     * Whether a class reference names the class the code is written in.
     */
    private static function isProjectClass(Node $class): bool
    {
        return $class instanceof Name && in_array($class->toLowerString(), self::PROJECT_CLASS_NAMES, true);
    }

    /**
     * Whether the class's own static method a callable names gives back the class itself.
     */
    private static function givesBackSameClass(Class_ $class, StaticCall $callable): bool
    {
        $methodName = $callable->name instanceof Node\Identifier ? $callable->name->name : '';
        $method = $class->getMethod($methodName);
        $returnType = $method?->returnType;

        return $returnType instanceof Name && in_array($returnType->toLowerString(), self::PROJECT_CLASS_NAMES, true);
    }

    /**
     * A fault at the node's line.
     */
    private static function faultAt(Node $node, string $what): string
    {
        return "{$node->getStartLine()}\t{$what}: give it a from<Type> factory and hand the items to its collect() "
            .'or a #[DataCollectionOf] property';
    }

    // ----------[ Tests ]----------

    /**
     * Code never maps items into a Data class one at a time where Laravel Data makes them itself from the items.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                $tail = ': give it a from<Type> factory and hand the items to its collect() or a #[DataCollectionOf] property';

                return [
                    new FixtureCase('items mapped into a data class by hand are listed and other mapping is not', ['tests/Fixtures/ManualDataMapping'], [
                        "21\tmaps items into ShelfItemData by hand{$tail}",
                        "30\tmaps items into ShelfItemData by hand{$tail}",
                        "39\tmaps items into ShelfItemData by hand{$tail}",
                        "50\tfills a list of ShelfItemData by hand{$tail}",
                        "26\tfills a list of ShelfLabelData by hand{$tail}",
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Let Laravel Data make the items: ';

            public function test_no_code_maps_items_into_a_data_class_by_hand(): void
            {
                $output = self::validatorFaults(ManualDataMappingValidator::class, 'app', 'domain');

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }
        };
    }
}
