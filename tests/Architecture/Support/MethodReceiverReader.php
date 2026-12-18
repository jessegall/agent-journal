<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Support\ScanCache\NodeIndex;

/**
 * The receivers of one method's calls, read as a model's: this object and its aliases, the new row its static
 * constructor makes, queries and rows of its own class, relations, and objects of other classes. A variable takes the
 * origin of the last value given it before the call, a typed parameter its class; anything else is unknown.
 */
final readonly class MethodReceiverReader
{
    /**
     * The calls on a query that answer one row.
     */
    private const array RECORD_REPLIES = [
        'first',
        'firstOrFail',
        'sole',
        'find',
        'findOrFail',
        'firstOr',
        'firstWhere',
    ];

    /**
     * The calls on a query that answer a collection of its rows.
     */
    private const array RECORDS_REPLIES = [
        'get',
        'all',
        'keyBy',
        'groupBy',
        'cursor',
        'lazy',
        'findMany',
    ];

    /**
     * The calls on the model itself that answer the same object.
     */
    private const array SAME_OBJECT = [
        'fill',
        'forceFill',
        'setAttribute',
        'setRawAttributes',
        'refresh',
        'setRelation',
        'unsetRelation',
        'syncOriginal',
        'makeHidden',
        'makeVisible',
    ];

    /**
     * The self queries.
     */
    private const array SELF_QUERIES = [
        'newQuery',
        'newModelQuery',
        'query',
    ];

    /**
     * @param  string  $type
     * @param  bool  $records
     * @param  bool  $isStatic
     * @param  list<array{name: string, position: int, value: Expr|null}>  $assignments
     * @param  array<string, string>  $parameterTypes  each typed parameter's class, by name
     * @param  list<string>  $recordMakers  the static methods of its own class that answer a new row of it
     */
    private function __construct(
        public string $type,
        public bool $records,
        public bool $isStatic,
        private array $assignments,
        private array $parameterTypes,
        private array $recordMakers,
    ) {}

    /**
     * @param  string  $type
     * @param  bool  $records
     * @param  Stmt\ClassMethod  $method
     * @param  list<string>  $recordMakers
     * @return self
     */
    public static function of(string $type, bool $records, Stmt\ClassMethod $method, array $recordMakers = []): self
    {
        $statements = $method->stmts ?? [];

        $functions = [
            ...NodeIndex::findInstanceOf($statements, Expr\Closure::class),
            ...NodeIndex::findInstanceOf($statements, Expr\ArrowFunction::class),
        ];

        $parameterTypes = [];
        $assignments = [];

        foreach ([
            $method,
            ...$functions,
        ] as $function) {
            foreach ($function->params as $parameter) {
                $name = self::nameOf($parameter->var);

                if ($name !== null && $parameter->type instanceof Node\Name) {
                    $parameterTypes[$name] = $parameter->type->toString();
                }
            }
        }

        foreach (NodeIndex::findInstanceOf($statements, Expr\Assign::class) as $assign) {
            $name = self::nameOf($assign->var);

            if ($name !== null) {
                $assignments[] = [
                    'name' => $name,
                    'position' => $assign->getEndFilePos(),
                    'value' => $assign->expr,
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($statements, Stmt\Foreach_::class) as $loop) {
            $name = self::nameOf($loop->valueVar);

            if ($name !== null) {
                $assignments[] = [
                    'name' => $name,
                    'position' => $loop->getStartFilePos(),
                    'value' => null,
                ];
            }
        }

        return new self(
            $type,
            $records,
            $method->isStatic(),
            $assignments,
            $parameterTypes,
            $recordMakers,
        );
    }

    /**
     * Whether the variable holds a closure the method made itself, so calling it runs code the scan reads.
     */
    public function isLocalFunction(string $name): bool
    {
        foreach ($this->assignments as $assignment) {
            $value = $assignment['value'];
            $isFunction = $value instanceof Expr\Closure || $value instanceof Expr\ArrowFunction;

            if ($assignment['name'] === $name && $isFunction) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  string  $class
     * @return bool
     */
    public function isSameClass(string $class): bool
    {
        return in_array(strtolower($class), ['self', 'static', strtolower($this->type)], true);
    }

    /**
     * Whether the expression is the bare query of its own class, self::query().
     */
    public function isPlainQuery(Expr $expression): bool
    {
        return $expression instanceof Expr\StaticCall
            && $expression->class instanceof Node\Name
            && $this->isSameClass($expression->class->toString())
            && $expression->name instanceof Node\Identifier
            && $expression->name->toString() === 'query';
    }

    /**
     * The expression a variable was last given before it stands, followed back through every variable; any other
     * expression is its own value.
     */
    public function valueOf(Expr $expression): Expr
    {
        $name = self::nameOf($expression);
        $value = $name === null || $name === 'this' ? false : $this->lastValueOf($name, $expression->getStartFilePos());

        if ($value instanceof Expr) {
            return $this->valueOf($value);
        }

        return $expression;
    }

    /**
     * @param  Expr  $expression
     * @return Receiver
     */
    public function receiverOf(Expr $expression): Receiver
    {
        return match (true) {
            $expression instanceof Expr\Variable => $this->receiverOfVariable($expression),
            $expression instanceof Expr\New_ => $this->receiverOfNew($expression),
            $expression instanceof Expr\PropertyFetch => $this->receiverOfProperty($expression->var),
            $expression instanceof Expr\NullsafePropertyFetch => $this->receiverOfProperty($expression->var),
            $expression instanceof Expr\MethodCall => $this->receiverOfCall($expression),
            $expression instanceof Expr\NullsafeMethodCall => $this->receiverOfCall($expression),
            $expression instanceof Expr\StaticCall => $this->receiverOfStaticCall($expression),
            $expression instanceof Expr\BinaryOp\Coalesce => $this->receiverOf($expression->left),
            $expression instanceof Expr\Clone_ => $this->receiverOf($expression->expr),
            default => Receiver::unknown(),
        };
    }

    /**
     * @param  Expr|null  $variable
     * @return string|null
     */
    private static function nameOf(Expr|null $variable = null): string|null
    {
        if ($variable instanceof Expr\Variable && is_string($variable->name)) {
            return $variable->name;
        }

        return null;
    }

    /**
     * @param  ReceiverOrigin  $origin
     * @return Receiver
     */
    private function selfReceiver(ReceiverOrigin $origin): Receiver
    {
        return new Receiver($origin, $this->type);
    }

    /**
     * @param  Expr\Variable  $variable
     * @return Receiver
     */
    private function receiverOfVariable(Expr\Variable $variable): Receiver
    {
        $name = self::nameOf($variable);

        if ($name === null) {
            return Receiver::unknown();
        }

        if ($name === 'this') {
            return $this->selfReceiver(ReceiverOrigin::Itself);
        }

        $value = $this->lastValueOf($name, $variable->getStartFilePos());

        if ($value !== false) {
            if ($value === null) {
                return Receiver::unknown();
            }

            return $this->receiverAfterAssignment($this->receiverOf($value), $value);
        }

        $class = $this->parameterTypes[$name] ?? null;

        return match (true) {
            $class === null => Receiver::unknown(),
            $this->isSameClass($class) => $this->selfReceiver(ReceiverOrigin::SameClass),
            default => new Receiver(ReceiverOrigin::DifferentClass, $class),
        };
    }

    /**
     * What a variable holds once the value was given it: a query only when the value is built on query(), else
     * the row its own class's static method answered.
     */
    private function receiverAfterAssignment(Receiver $receiver, Expr $value): Receiver
    {
        return match (true) {
            $receiver->origin->is(ReceiverOrigin::Relation) => Receiver::unknown(),
            $this->isRecordOfSameClass($receiver, $value) => $this->selfReceiver(ReceiverOrigin::SameClass),
            default => $receiver,
        };
    }

    /**
     * Whether it is record of same class.
     */
    private function isRecordOfSameClass(Receiver $receiver, Expr $value): bool
    {
        return $receiver->origin->is(ReceiverOrigin::SelfQuery) && ! $this->isBuiltOnQuery($value);
    }

    /**
     * @param  Expr  $value
     * @return bool
     */
    private function isBuiltOnQuery(Expr $value): bool
    {
        while ($value instanceof Expr\MethodCall || $value instanceof Expr\NullsafeMethodCall) {
            $value = $value->var;
        }

        return $this->isPlainQuery($value);
    }

    /**
     * The value last given the variable before the position: false when it was never given one, null when a loop
     * gave it each element.
     */
    private function lastValueOf(string $name, int $position): Expr|false|null
    {
        $last = false;
        $lastPosition = -1;

        foreach ($this->assignments as $assignment) {
            $isLater = $assignment['position'] < $position && $assignment['position'] > $lastPosition;

            if ($assignment['name'] === $name && $isLater) {
                $last = $assignment['value'];
                $lastPosition = $assignment['position'];
            }
        }

        return $last;
    }

    /**
     * @param  Expr\New_  $made
     * @return Receiver
     */
    private function receiverOfNew(Expr\New_ $made): Receiver
    {
        if (! $made->class instanceof Node\Name) {
            return Receiver::unknown();
        }

        $class = $made->class->toString();

        if ($this->isSameClass($class)) {
            return $this->selfReceiver(ReceiverOrigin::NewRecord);
        }

        return new Receiver(ReceiverOrigin::DifferentClass, $class);
    }

    /**
     * @param  Expr  $owner
     * @return Receiver
     */
    private function receiverOfProperty(Expr $owner): Receiver
    {
        $isDeclaredProperty = $this->receiverOf($owner)->origin->is(ReceiverOrigin::Itself);

        if ($isDeclaredProperty) {
            return new Receiver(ReceiverOrigin::Property);
        }

        return Receiver::unknown();
    }

    /**
     * @param  Expr\MethodCall|Expr\NullsafeMethodCall  $call
     * @return Receiver
     */
    private function receiverOfCall(Expr\MethodCall|Expr\NullsafeMethodCall $call): Receiver
    {
        $receiver = $this->receiverOf($call->var);
        $origin = $receiver->origin;
        $method = $call->name instanceof Node\Identifier ? $call->name->toString() : '';
        $repliesRecords = $origin->isQuery() && in_array($method, self::RECORDS_REPLIES, true);
        $startsSelfQuery = $origin->is(ReceiverOrigin::Itself) && in_array($method, self::SELF_QUERIES, true);

        return match (true) {
            $origin->isSameRecord() && in_array($method, self::SAME_OBJECT, true) => $receiver,
            $startsSelfQuery => $this->selfReceiver(ReceiverOrigin::SelfQuery),
            $origin->isSameRecord() => new Receiver(ReceiverOrigin::Relation),
            in_array($method, self::RECORD_REPLIES, true) => new Receiver($origin->recordOfQuery(), $receiver->class),
            $repliesRecords => new Receiver(ReceiverOrigin::Unknown, $receiver->class),
            $origin->is(ReceiverOrigin::SelfQuery) && $method === 'create' => $this->selfReceiver(ReceiverOrigin::NewRecord),
            $origin->isQuery() => $receiver,
            default => new Receiver(ReceiverOrigin::Unknown, $receiver->class),
        };
    }

    /**
     * @param  Expr\StaticCall  $call
     * @return Receiver
     */
    private function receiverOfStaticCall(Expr\StaticCall $call): Receiver
    {
        if (! $call->class instanceof Node\Name || ! $call->name instanceof Node\Identifier) {
            return Receiver::unknown();
        }

        $class = $call->class->toString();
        $method = $call->name->toString();
        $makesRecord = $method === 'create' || in_array($method, $this->recordMakers, true);

        return match (true) {
            $this->isSameClass($class) && $makesRecord => $this->selfReceiver(ReceiverOrigin::NewRecord),
            $this->isSameClass($class) => $this->selfReceiver(ReceiverOrigin::SelfQuery),
            default => new Receiver(ReceiverOrigin::DifferentQuery, $class),
        };
    }
}
