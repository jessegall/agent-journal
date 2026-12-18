<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Models\QueryOptionCallWriter;

/**
 * A model query read with first() and then wrapped in Option::fromValue, in one expression or through a local used
 * for nothing else, where the query's option() gives the Option itself. Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class FirstWrappedInOptionValidator extends CodeValidator
{
    /**
     * The static and instance calls that start a model query.
     */
    private const array QUERY_STARTS = [
        'query',
        'newQuery',
        'newModelQuery',
    ];

    /**
     * The end of a return type that makes a method a relation, which forwards option() to its query.
     */
    private const string RELATION_TYPE = '/(Has|Belongs|Morph)[A-Za-z]*$/';

    /**
     * The fault.
     */
    private const string FAULT = 'first() wrapped in Option::fromValue: call option() on the query';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'first-wrapped-in-option:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            foreach (self::wrapsIn($class) as $wrap) {
                $faults[] = "{$wrap->getStartLine()}\t".self::FAULT;
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Ask the query for its Option: ->option() in place of ->first() wrapped in Option::fromValue. Fix them '
            .'all with php tools/refactor query-option-calls --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new QueryOptionCallWriter();
    }

    /**
     * The Option::fromValue calls of the class that wrap a model query's first(), directly or through a local.
     *
     * @param  Class_  $class
     * @return list<StaticCall>
     */
    public static function wrapsIn(Class_ $class): array
    {
        $wraps = [];

        foreach (NodeIndex::findInstanceOf([$class], StaticCall::class) as $wrap) {
            if (self::isOptionWrap($wrap) && self::queryReadBy($wrap, $class) !== null) {
                $wraps[] = $wrap;
            }
        }

        return $wraps;
    }

    /**
     * The first() call an Option::fromValue wraps, itself or through the local it was assigned to just before; none
     * when it wraps anything else.
     */
    public static function queryReadBy(StaticCall $wrap, Class_ $class): MethodCall|null
    {
        $wrapped = $wrap->getArgs()[0]->value;

        if ($wrapped instanceof Variable) {
            $assign = self::onlyAssignOf($wrap, $wrapped);
            $wrapped = $assign?->expr;
        }

        $isQueryRead = $wrapped instanceof MethodCall && self::isFirstOfQuery($wrapped, $class);

        if ($isQueryRead) {
            return $wrapped;
        }

        return null;
    }

    /**
     * The assignment to the wrapped local in the statement just before the wrap's own, both directly in a function's
     * body, when the local is used nowhere else in the function.
     */
    public static function onlyAssignOf(StaticCall $wrap, Variable $local): Assign|null
    {
        $statement = self::statementOf($wrap);
        $parent = $statement?->getAttribute('parent');
        $siblings = $parent instanceof FunctionLike ? (array) $parent->getStmts() : [];
        $position = array_search($statement, $siblings, true);
        $before = is_int($position) && $position > 0 ? $siblings[$position - 1] : null;
        $assign = $before instanceof Expression ? $before->expr : null;

        $isAssignToLocal = $assign instanceof Assign
            && $assign->var instanceof Variable
            && $assign->var->name === $local->name;

        if ($isAssignToLocal && self::usesOf($parent, $local) === 2) {
            return $assign;
        }

        return null;
    }

    /**
     * Whether the node is a call of Option::fromValue with one argument.
     */
    private static function isOptionWrap(StaticCall $node): bool
    {
        $isFromValue = $node->class instanceof Name
            && $node->class->getLast() === 'Option'
            && $node->name instanceof Identifier
            && $node->name->name === 'fromValue';

        return $isFromValue && ! $node->isPartialFunctionApplication() && count($node->getArgs()) === 1;
    }

    /**
     * Whether the call is first() with no arguments on a model query or a relation of the class.
     */
    private static function isFirstOfQuery(MethodCall $call, Class_ $class): bool
    {
        $isFirst = $call->name instanceof Identifier && $call->name->name === 'first' && $call->getArgs() === [];

        return $isFirst && self::startsQuery($call->var, $class);
    }

    /**
     * Whether the chain under a call starts with a model query: X::query(), newQuery() or a relation of the class.
     */
    private static function startsQuery(Expr $chain, Class_ $class): bool
    {
        while ($chain instanceof MethodCall) {
            $name = $chain->name instanceof Identifier ? $chain->name->name : '';

            if (in_array($name, self::QUERY_STARTS, true)) {
                return true;
            }

            if ($chain->var instanceof Variable && $chain->var->name === 'this') {
                return self::isRelation($class, $name);
            }

            $chain = $chain->var;
        }

        $name = $chain instanceof StaticCall && $chain->name instanceof Identifier ? $chain->name->name : '';

        return in_array($name, self::QUERY_STARTS, true);
    }

    /**
     * Whether the class declares the method with a relation as its return type.
     */
    private static function isRelation(Class_ $class, string $method): bool
    {
        $returnType = $class->getMethod($method)?->returnType;

        return $returnType instanceof Name && self::regexMatch(self::RELATION_TYPE, $returnType->getLast()) === 1;
    }

    /**
     * The statement the node stands in.
     */
    private static function statementOf(Node $node): Expression|Return_|null
    {
        $current = $node;

        while ($current instanceof Node && ! $current instanceof Expression && ! $current instanceof Return_) {
            $current = $current->getAttribute('parent');
        }

        if ($current instanceof Node) {
            return $current;
        }

        return null;
    }

    /**
     * How often the function that holds the statements uses the local.
     */
    private static function usesOf(Node|null $parent, Variable $local): int
    {
        $function = $parent;

        while ($function instanceof Node && ! $function instanceof FunctionLike) {
            $function = $function->getAttribute('parent');
        }

        $uses = 0;
        $variables = $function instanceof Node ? NodeIndex::findInstanceOf([$function], Variable::class) : [];

        foreach ($variables as $variable) {
            $uses += $variable->name === $local->name ? 1 : 0;
        }

        return $uses;
    }

    // ----------[ Tests ]----------

    /**
     * No model query is read with first() and wrapped in an Option by hand.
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
                $fault = "\tfirst() wrapped in Option::fromValue: call option() on the query";

                return [
                    new FixtureCase(
                        'a query or relation read with first() and wrapped is found, and a list or a reused local is not',
                        [
                            'tests/Fixtures/FirstWrappedInOption',
                        ],
                        [
                            "19{$fault}",
                            "24{$fault}",
                            "31{$fault}",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
