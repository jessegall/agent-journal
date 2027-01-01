<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp\BooleanAnd;
use PhpParser\Node\Expr\BinaryOp\BooleanOr;
use PhpParser\Node\Expr\BinaryOp\LogicalAnd;
use PhpParser\Node\Expr\BinaryOp\LogicalOr;
use PhpParser\Node\Expr\BooleanNot;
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
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds in a page's class each yes-or-no, a private method whose body is one && or || or a local assigned one, whose
 * checks read two or more different sources (properties typed as an Api, a Store or a Reader, also through the
 * class's own methods) and that chooses a fixed value: it is the condition of an if that returns one, or of a ternary
 * that gives one, or it is handed to a method of the class that uses it so. One that only filters a list, or is only
 * handed on, is left.
 */
final class GuessedStatusReader
{
    /**
     * The end of a type's name that makes a property a source.
     */
    private const string SOURCE_TYPE = '/(Api|Store|Reader)$/';

    /**
     * The joins of checks.
     */
    private const array JOINS = [BooleanAnd::class, BooleanOr::class, LogicalAnd::class, LogicalOr::class];

    private const array CALLS = [MethodCall::class, NullsafeMethodCall::class, StaticCall::class];

    private const array FETCHES = [PropertyFetch::class, NullsafePropertyFetch::class];

    /**
     * The receivers by which a class calls its own static method.
     */
    private const array PROJECT_CLASSES = ['self', 'static'];

    /**
     * The sources each method of the class reads, by its lowercase name, worked out once.
     *
     * @var array<string, list<string>>
     */
    private array $methodSources = [];

    /**
     * @param  list<string>  $sources  the names of the class's source properties
     * @param  array<string, ClassMethod>  $methods  the class's methods by lowercase name
     */
    private function __construct(
        private readonly array $sources,
        private readonly array $methods,
    ) {}

    /**
     * Every guessed status of the class.
     *
     * @param  Class_  $class
     * @return list<GuessedStatus>
     */
    public static function statusesIn(Class_ $class): array
    {
        $methods = [];

        foreach ($class->getMethods() as $method) {
            $methods[$method->name->toLowerString()] = $method;
        }

        $sources = self::sourcesOf($class);

        if (count($sources) < 2) {
            return [];
        }

        return new self($sources, $methods)->statuses();
    }

    /**
     * The names of the properties whose type is an Api, a Store or a Reader.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function sourcesOf(Class_ $class): array
    {
        $sources = [];

        foreach ($class->getProperties() as $property) {
            foreach (self::isSourceType($property->type) ? $property->props : [] as $declared) {
                $sources[] = $declared->name->toString();
            }
        }

        foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
            $isSource = $parameter->isPromoted()
                && self::isSourceType($parameter->type)
                && $parameter->var instanceof Variable;

            if ($isSource && is_string($parameter->var->name)) {
                $sources[] = $parameter->var->name;
            }
        }

        return array_values(array_unique($sources));
    }

    /**
     * Whether the declared type is a class named as an Api, a Store or a Reader.
     */
    private static function isSourceType(Node|null $type = null): bool
    {
        return $type instanceof Name && preg_match(self::SOURCE_TYPE, $type->getLast()) === 1;
    }

    /**
     * Every guessed status of the class, its methods first, then its locals.
     *
     * @return list<GuessedStatus>
     */
    private function statuses(): array
    {
        $statuses = [];

        foreach ($this->methods as $method) {
            $status = $this->methodStatusOf($method);

            if ($status !== null) {
                $statuses[] = $status;
            }
        }

        foreach ($this->methods as $method) {
            foreach (NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class) as $assign) {
                $status = $this->localStatusOf($method, $assign);

                if ($status !== null) {
                    $statuses[] = $status;
                }
            }
        }

        return $statuses;
    }

    /**
     * The private method as a guessed status; none when it is not one.
     */
    private function methodStatusOf(ClassMethod $method): GuessedStatus|null
    {
        $statement = count($method->stmts ?? []) === 1 ? $method->stmts[0] : null;
        $join = $statement instanceof Return_ ? $statement->expr : null;
        $sources = $method->isPrivate() && $join !== null ? $this->joinedSourcesOf($join) : [];

        if ($sources === [] || ! array_any($this->callsOf($method->name->toLowerString()), $this->isChoice(...))) {
            return null;
        }

        return new GuessedStatus($method->name, $method->name->toString(), $sources);
    }

    /**
     * The assignment of a local as a guessed status; none when it is not one.
     */
    private function localStatusOf(ClassMethod $method, Assign $assign): GuessedStatus|null
    {
        $local = $assign->var instanceof Variable && is_string($assign->var->name) ? $assign->var->name : null;

        if ($local === null || ! $assign->getAttribute('parent') instanceof Expression) {
            return null;
        }

        $sources = $this->joinedSourcesOf($assign->expr);

        if ($sources === []) {
            return null;
        }

        $reads = $this->readsOf($method, $local, $assign);

        if (! array_any($reads, $this->isChoice(...))) {
            return null;
        }

        return new GuessedStatus($assign, "{$method->name} \${$local}", $sources);
    }

    /**
     * The sources a join of checks reads when two or more of its checks read sources and they read two or more
     * different ones; empty otherwise.
     *
     * @param  Expr  $join
     * @return list<string>
     */
    private function joinedSourcesOf(Expr $join): array
    {
        if (! self::isJoin($join)) {
            return [];
        }

        $read = array_map($this->sourcesReadBy(...), self::conditionsOf($join));
        $reading = array_values(array_filter($read, static fn (array $sources): bool => $sources !== []));
        $sources = array_values(array_unique(array_merge(...$reading)));

        sort($sources);

        if (count($reading) >= 2 && count($sources) >= 2) {
            return $sources;
        }

        return [];
    }

    /**
     * Whether the expression joins checks with && or ||.
     */
    private static function isJoin(Expr $expression): bool
    {
        return in_array($expression::class, self::JOINS, true);
    }

    /**
     * The checks a join holds, through the joins and negations inside it.
     *
     * @param  Expr  $expression
     * @return list<Expr>
     */
    private static function conditionsOf(Expr $expression): array
    {
        if ($expression instanceof BooleanNot) {
            return self::conditionsOf($expression->expr);
        }

        if (! $expression instanceof Expr\BinaryOp || ! self::isJoin($expression)) {
            return [$expression];
        }

        return [...self::conditionsOf($expression->left), ...self::conditionsOf($expression->right)];
    }

    /**
     * The sources the nodes read: the source properties they fetch, and those the class's own methods they call read.
     *
     * @param  Node|array<Node>  $nodes
     * @return list<string>
     */
    private function sourcesReadBy(Node|array $nodes): array
    {
        $sources = [];

        foreach (NodeIndex::findOfTypes($nodes, self::FETCHES, $this->isSourceFetch(...)) as $fetch) {
            $sources[] = self::identifierOf($fetch);
        }

        foreach (NodeIndex::findOfTypes($nodes, self::CALLS, $this->isInstanceCall(...)) as $call) {
            array_push($sources, ...$this->sourcesOfMethod(strtolower(self::identifierOf($call))));
        }

        return array_values(array_unique($sources));
    }

    /**
     * The sources the method reads, through the methods it calls; a method already being read counts as none.
     *
     * @param  string  $name
     * @return list<string>
     */
    private function sourcesOfMethod(string $name): array
    {
        if (isset($this->methodSources[$name])) {
            return $this->methodSources[$name];
        }

        $this->methodSources[$name] = [];

        return $this->methodSources[$name] = $this->sourcesReadBy($this->methods[$name]->stmts ?? []);
    }

    /**
     * The name a fetch or call is made by; empty when it is worked out.
     */
    private static function identifierOf(Node $node): string
    {
        $name = $node->name ?? null;

        if ($name instanceof Identifier) {
            return $name->toString();
        }

        return '';
    }

    /**
     * Whether the node fetches a source property of the object.
     */
    private function isSourceFetch(Node $node): bool
    {
        $isFetch = $node instanceof PropertyFetch || $node instanceof NullsafePropertyFetch;

        return $isFetch && self::isTheObject($node->var) && $node->name instanceof Identifier
            && in_array($node->name->toString(), $this->sources, true);
    }

    /**
     * Whether the node calls, or hands on, a method of the class.
     */
    private function isInstanceCall(Node $node): bool
    {
        $isOnObject = ($node instanceof MethodCall || $node instanceof NullsafeMethodCall)
            && self::isTheObject($node->var);

        $isOnClass = $node instanceof StaticCall && $node->class instanceof Name
            && in_array($node->class->toLowerString(), self::PROJECT_CLASSES, true);

        return ($isOnObject || $isOnClass) && $node->name instanceof Identifier
            && isset($this->methods[$node->name->toLowerString()]);
    }

    /**
     * Whether the expression is the object itself.
     */
    private static function isTheObject(Expr $expression): bool
    {
        return $expression instanceof Variable && $expression->name === 'this';
    }

    /**
     * Every call of the class's method of that lowercase name made on the object or the class, handed-on ones left out.
     *
     * @param  string  $name
     * @return list<MethodCall|NullsafeMethodCall|StaticCall>
     */
    private function callsOf(string $name): array
    {
        $calls = [];

        foreach ($this->methods as $method) {
            foreach (NodeIndex::findOfTypes($method->stmts ?? [], self::CALLS, $this->isInstanceCall(...)) as $call) {
                $isCall = $call instanceof MethodCall
                    || $call instanceof NullsafeMethodCall
                    || $call instanceof StaticCall;

                if (
                    $isCall
                    && strtolower(self::identifierOf($call)) === $name
                    && ! $call->isPartialFunctionApplication()
                ) {
                    $calls[] = $call;
                }
            }
        }

        return $calls;
    }

    /**
     * Every read of the local in the method other than the assignment itself.
     *
     * @param  ClassMethod  $method
     * @param  string  $local
     * @param  Assign  $assign
     * @return list<Variable>
     */
    private function readsOf(ClassMethod $method, string $local, Assign $assign): array
    {
        $variables = NodeIndex::findInstanceOf($method->stmts ?? [], Variable::class);

        return array_values(array_filter(
            $variables,
            static fn (Variable $node): bool => $node->name === $local && $node !== $assign->var,
        ));
    }

    /**
     * Whether the value chooses a fixed value where it stands, or in the method of the class it is handed to.
     */
    private function isChoice(Expr $value): bool
    {
        return self::isConditionOfFixedValue($value) || $this->isHandedToChoice($value);
    }

    /**
     * Whether the value, or its negation, is the condition of an if that returns a fixed value, or of a ternary that
     * gives one.
     */
    private static function isConditionOfFixedValue(Expr $value): bool
    {
        $parent = $value->getAttribute('parent');
        $condition = $parent instanceof BooleanNot ? $parent : $value;
        $holder = $condition->getAttribute('parent');

        return match (true) {
            $holder instanceof If_, $holder instanceof ElseIf_ => $holder->cond === $condition
                && self::returnsFixedValue($holder->stmts),
            $holder instanceof Ternary => $holder->cond === $condition && self::givesFixedValue($holder),
            default => false,
        };
    }

    /**
     * Whether returning a fixed value is all the block does.
     *
     * @param  array<Node\Stmt>  $statements
     * @return bool
     */
    private static function returnsFixedValue(array $statements): bool
    {
        $statement = count($statements) === 1 ? reset($statements) : null;

        return $statement instanceof Return_ && $statement->expr !== null && FixedValueReader::isFixed($statement->expr);
    }

    /**
     * Whether the ternary gives a fixed value on one of its sides.
     */
    private static function givesFixedValue(Ternary $ternary): bool
    {
        return ($ternary->if !== null && FixedValueReader::isFixed($ternary->if)) || FixedValueReader::isFixed($ternary->else);
    }

    /**
     * Whether the value is handed to a method of the class whose parameter for it is the condition of a fixed value.
     */
    private function isHandedToChoice(Expr $value): bool
    {
        $argument = $value->getAttribute('parent');
        $call = $argument instanceof Arg ? $argument->getAttribute('parent') : null;

        if (! $argument instanceof Arg || $call === null || ! $this->isInstanceCall($call) || $call->isPartialFunctionApplication()) {
            return false;
        }

        $method = $this->methods[$call->name->toLowerString()];
        $parameter = self::parameterOf($method, $call->args, $argument);

        if ($parameter === null) {
            return false;
        }

        $variables = NodeIndex::findInstanceOf($method->stmts ?? [], Variable::class);
        $reads = array_filter($variables, static fn (Variable $node): bool => $node->name === $parameter);

        return array_any($reads, self::isConditionOfFixedValue(...));
    }

    /**
     * The name of the method's parameter the argument fills, by its name or its place.
     *
     * @param  ClassMethod  $method
     * @param  array<Arg|Node\VariadicPlaceholder>  $arguments
     * @param  Arg  $argument
     * @return string|null
     */
    private static function parameterOf(ClassMethod $method, array $arguments, Arg $argument): string|null
    {
        if ($argument->name !== null) {
            return $argument->name->toString();
        }

        $position = array_search($argument, $arguments, true);
        $parameter = $position === false ? null : ($method->params[$position] ?? null);
        $variable = $parameter?->var;

        if ($variable instanceof Variable && is_string($variable->name)) {
            return $variable->name;
        }

        return null;
    }
}
