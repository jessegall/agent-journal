<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\PropertyHook;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Support\CallTargetReader;
use Tools\Refactoring\PHP\Support\Exceptions\ValueFlowStopped;

/**
 * Follows a value from where it starts to every place it is handed on: the parameter a call's argument fills, the
 * property of the key a value class is made or cloned with (from(), its from<Type> makers and clone()), the property a
 * get hook gives, and the reads of a promoted property on objects of its class across the code. A caller starts a chain
 * at the parameters a value starts in and visits each parameter the chain reaches; while it reads a parameter's uses it
 * calls follow() for each place that hands the value on, and the tracer adds the parameter that place fills to the
 * chain.
 *
 * A caller starts a chain at the parameters a value starts in and visits each parameter the chain reaches; while it
 * reads a parameter's uses it asks follow() of each place that hands the value on, and the tracer adds the parameter
 * that place fills to the chain.
 */
final class ValueFlowTracer
{
    /**
     * The maker the data library gives every value class, which takes the values of its properties by name or the one
     * value its from<Type> maker takes.
     */
    private const string VALUE_METHOD = 'from';

    /**
     * The function that copies an object, given the properties to change by name.
     */
    private const string CLONE_FUNCTION = 'clone';

    /**
     * The hook that gives a property's value when it is read.
     */
    private const string GET_HOOK = 'get';

    /**
     * The name of a constructor.
     */
    private const string CONSTRUCTOR = '__construct';

    /**
     * The model method that fills columns from a value by its property names.
     */
    private const string FILL_METHOD = 'fillFromData';

    /**
     * The followed methods, by the method as a call names it.
     *
     * @var array<string, TreeMethod>
     */
    private readonly array $methods;

    /**
     * Every read of a property by a plain name in the followed files, by the name, with its file.
     *
     * @var array<string, list<array{TreeFile, PropertyFetch|NullsafePropertyFetch}>>
     */
    private readonly array $propertyReads;

    /**
     * The types of values the whole tree gives.
     */
    private readonly TreeValueTypeReader $valueTypes;

    /**
     * Every from() call that reaches a from<Type> maker, by the maker as a call names it; read once, when first needed.
     *
     * @var array<string, list<array{TreeFile, StaticCall}>>|null
     */
    private array|null $valueCalls = null;

    /**
     * Every call that fills a model's columns from a value by its property names; read once, when first asked.
     *
     * @var list<array{TreeFile, MethodCall}>|null
     */
    private array|null $fillCalls = null;

    /**
     * The parameters of the chain being followed that are still to be visited.
     *
     * @var list<FlowParameter>
     */
    private array $pending = [];

    /**
     * The hooked properties of the chain being followed, with their files.
     *
     * @var list<array{TreeFile, Property}>
     */
    private array $properties = [];

    /**
     * The arguments of the chain being followed that hand its value on, by object id.
     *
     * @var array<int, Arg>
     */
    private array $handedArguments = [];

    /**
     * @param  CodebaseTree  $tree
     * @param  TypeFamilyIndex  $types
     * @param  MethodCallIndex  $calls  the calls of the followed methods
     * @param  TreeNodeIndex  $nodes  the nodes of the tree the tracer reads, from one walk of each file
     * @param  list<TreeMethod>  $methods  the methods whose parameters a value may be handed to
     * @param  \Closure(Param|Property): bool  $takesValue  whether a parameter or a hooked property takes the value
     * @param  \Closure(Param|Property): bool  $joinsChain  whether one that takes the value joins the chain, rather
     *                                                      than taking it as it is
     * @param  \Closure(TreeFile): bool  $isFollowedFile  whether the reads of a file are followed
     */
    public function __construct(
        private readonly CodebaseTree $tree,
        private readonly TypeFamilyIndex $types,
        private readonly MethodCallIndex $calls,
        private readonly TreeNodeIndex $nodes,
        array $methods,
        private readonly \Closure $takesValue,
        private readonly \Closure $joinsChain,
        private readonly \Closure $isFollowedFile,
    ) {
        $targets = array_map(static fn (TreeMethod $method): string => $method->target(), $methods);

        $this->methods = array_combine($targets, $methods);
        $this->propertyReads = $this->propertyReadsIn();
        $this->valueTypes = new TreeValueTypeReader($tree, $types);
    }

    /**
     * The argument a call gives the parameter, by the parameter's name when it is named, else by its place; a
     * placeholder of a partial call takes its place and gives none.
     *
     * @param  list<Node>  $arguments  the call's arguments, placeholders included
     * @param  Param  $parameter
     * @param  int  $position
     * @return Arg|null
     */
    public static function argumentFor(array $arguments, Param $parameter, int $position): Arg|null
    {
        /** @var Variable $variable */
        $variable = $parameter->var;

        foreach ($arguments as $index => $argument) {
            if (! $argument instanceof Arg) {
                continue;
            }

            $isNamed = $argument->name !== null && $argument->name->toString() === $variable->name;
            $isPlaced = $argument->name === null && $index === $position;

            if ($isNamed || $isPlaced) {
                return $argument;
            }
        }

        return null;
    }

    /**
     * Starts a new chain, with nothing followed yet.
     */
    public function start(): void
    {
        $this->pending = [];
        $this->properties = [];
        $this->handedArguments = [];
    }

    /**
     * Follows the value from the parameters it starts in and the ones follow() found since the start, visiting each
     * parameter the chain reaches once, in the order it is reached; a visit that throws stops the chain.
     *
     * @template T
     *
     * @param  list<FlowParameter>  $origins
     * @param  \Closure(FlowParameter): T  $visit  what the caller makes of a parameter, asking follow() of its uses
     * @return ValueChain<T>
     */
    public function chain(array $origins, \Closure $visit): ValueChain
    {
        array_push($this->pending, ...$origins);

        $parameters = [];
        $seen = [];

        while ($this->pending !== []) {
            $parameter = array_shift($this->pending);

            if (in_array($parameter->parameter, $seen, true)) {
                continue;
            }

            $seen[] = $parameter->parameter;

            $parameters[] = $visit($parameter);
        }

        return new ValueChain($parameters, $this->properties, $this->handedArguments);
    }

    /**
     * Whether the place hands the value on to a place the tracer follows, which then joins the chain: an argument of a
     * followed method, an item of the keyed array a value class is made or cloned from, or the body of a get hook.
     */
    public function follow(Node $node): bool
    {
        return match (true) {
            $node instanceof Arg => $this->followArgument($node),
            $node instanceof ArrayItem => $this->followArrayItem($node),
            $node instanceof PropertyHook => $this->followHook($node),
            default => false,
        };
    }

    /**
     * The calls of the method: the ones the call index ties to it, and the from() calls a from<Type> maker takes.
     *
     * @param  TreeMethod  $method
     * @return list<array{TreeFile, New_|StaticCall|MethodCall}>
     */
    public function callsOf(TreeMethod $method): array
    {
        $this->valueCalls ??= $this->valueCallsIn();

        return [
            ...$this->calls->callsOf($method->target()),
            ...$this->valueCalls[$method->target()] ?? [],
        ];
    }

    /**
     * Every read of the promoted property on another object of its class, written outside the class, with its file.
     *
     * @param  FlowParameter  $property
     * @return list<array{TreeFile, PropertyFetch|NullsafePropertyFetch}>
     *
     * @throws ValueFlowStopped when an object the property is read on cannot be typed from the tree
     */
    public function foreignReadsOf(FlowParameter $property): array
    {
        foreach ($this->untypedReadsOf($property) as [$file, $read]) {
            $line = $read->getStartLine();

            throw ValueFlowStopped::because("its property is read on an object the tool cannot type at {$file->path}:{$line}");
        }

        $this->assertNotFilled($property);

        return $this->typedReadsOf($property);
    }

    /**
     * Every read of the property's name on an object known to be of its class, outside the class, with its file.
     *
     * @param  FlowParameter  $property
     * @return list<array{TreeFile, PropertyFetch|NullsafePropertyFetch}>
     */
    public function typedReadsOf(FlowParameter $property): array
    {
        return $this->readsOutside($property, fn (string|null $type): bool => $type !== null && $this->isOfClass($type, $property->className));
    }

    /**
     * Every read of the property's name on an object the tree cannot type, which may be of its class, with its file.
     *
     * @param  FlowParameter  $property
     * @return list<array{TreeFile, PropertyFetch|NullsafePropertyFetch}>
     */
    public function untypedReadsOf(FlowParameter $property): array
    {
        return $this->readsOutside($property, static fn (string|null $type): bool => $type === null);
    }

    /**
     * Every read of the property's name outside its class on an object whose type passes the test, with its file.
     *
     * @param  FlowParameter  $property
     * @param  \Closure(string|null): bool  $isWanted
     * @return list<array{TreeFile, PropertyFetch|NullsafePropertyFetch}>
     */
    private function readsOutside(FlowParameter $property, \Closure $isWanted): array
    {
        $reads = [];

        foreach ($this->propertyReads[$property->name()] ?? [] as [$file, $read]) {
            $isSameClass = TreeMethod::classOf($read) === $property->class && $read->var instanceof Variable && $read->var->name === 'this';

            if (! $isSameClass && $isWanted($this->valueTypes->typeOf($read->var))) {
                $reads[] = [
                    $file,
                    $read,
                ];
            }
        }

        return $reads;
    }

    /**
     * Refuses a property of a value a model fills its columns from by name, as the column of that name then takes the
     * value without a read the tracer can follow.
     *
     * @param  FlowParameter  $property
     *
     * @throws ValueFlowStopped
     */
    private function assertNotFilled(FlowParameter $property): void
    {
        $this->fillCalls ??= $this->fillCallsIn();

        foreach ($this->fillCalls as [$file, $call]) {
            $value = $call->getArgs()[0]->value;

            if ($this->isOfClass($this->valueTypes->typeOf($value), $property->className)) {
                $line = $call->getStartLine();

                throw ValueFlowStopped::because("a model fills its columns from it by name at {$file->path}:{$line}");
            }
        }
    }

    /**
     * Every call in the followed files that fills a model's columns from a value by its property names.
     *
     * @return list<array{TreeFile, MethodCall}>
     */
    private function fillCallsIn(): array
    {
        $calls = [];

        foreach ($this->nodes->nodesOf(MethodCall::class) as [$file, $call]) {
            $isFill = $call->name instanceof Identifier && $call->name->toString() === self::FILL_METHOD;

            if ($isFill && ! $call->isFirstClassCallable() && $call->args !== [] && ($this->isFollowedFile)($file)) {
                $calls[] = [
                    $file,
                    $call,
                ];
            }
        }

        return $calls;
    }

    /**
     * Whether the type is the class or one below it.
     */
    private function isOfClass(string|null $type, string $className): bool
    {
        return $type === $className || ($type !== null && $this->types->isBelow($type, $className));
    }

    /**
     * Whether the argument hands the value on to a parameter of a followed method that takes it.
     */
    private function followArgument(Arg $argument): bool
    {
        $call = $argument->getAttribute('parent');
        $isCall = $call instanceof New_ || $call instanceof StaticCall || $call instanceof MethodCall;
        $method = $isCall ? $this->methodCalledBy($call) : null;

        if ($method === null || $argument->unpack) {
            return false;
        }

        foreach ($method->method->params as $position => $parameter) {
            $isFilled = self::argumentFor(array_values($call->args), $parameter, $position) === $argument;

            if ($isFilled && ($this->takesValue)($parameter)) {
                $this->handedArguments[spl_object_id($argument)] = $argument;

                $this->handOn($method, $parameter, $position);

                return true;
            }
        }

        return false;
    }

    /**
     * The followed method the call reaches: the one the call index ties it to, or the from<Type> maker a from() call
     * with one value reaches.
     */
    public function methodCalledBy(New_|StaticCall|MethodCall $call): TreeMethod|null
    {
        $target = $this->calls->targetOf($call);

        if ($target !== null) {
            return $this->methods[$target] ?? null;
        }

        if ($call instanceof StaticCall) {
            return $this->typedMethodOf($call);
        }

        return null;
    }

    /**
     * The from<Type> maker a from() call with one value that is no array reaches: the static method of the value class,
     * or of a class above it, whose one parameter takes the value's type.
     */
    private function typedMethodOf(StaticCall $call): TreeMethod|null
    {
        $isValueMethod = $call->name instanceof Identifier && $call->name->toString() === self::VALUE_METHOD;
        $arguments = $isValueMethod && ! $call->isPartialFunctionApplication() ? $call->getArgs() : [];
        $isOneValue = count($arguments) === 1 && ! $arguments[0]->value instanceof Array_ && ! $arguments[0]->unpack;
        $className = $isOneValue ? $this->valueTypes->typeOf($call) : null;
        $valueType = $className === null ? null : $this->valueTypes->typeOf($arguments[0]->value);

        if ($valueType === null) {
            return null;
        }

        $family = [
            $className,
            ...$this->types->ancestorsOf($className),
        ];

        foreach ($family as $declaringName) {
            foreach ($this->tree->classDeclaration($declaringName)?->getMethods() ?? [] as $method) {
                $methodTakingValue = $this->typedMethodTaking($declaringName, $method, $valueType);

                if ($methodTakingValue !== null) {
                    return $methodTakingValue;
                }
            }
        }

        return null;
    }

    /**
     * The followed method when it is a static from<Type> maker whose one parameter takes the type.
     */
    private function typedMethodTaking(string $className, ClassMethod $method, string $valueType): TreeMethod|null
    {
        $name = $method->name->toString();
        $isTypedMethod = $method->isStatic() && str_starts_with($name, self::VALUE_METHOD) && $name !== self::VALUE_METHOD && count($method->params) === 1;
        $methodTakingValue = $isTypedMethod ? $this->methods[CallTargetReader::targetOf($className, $name)] ?? null : null;
        $declaration = $methodTakingValue?->class;
        $isTyped = $declaration instanceof Node\Stmt\Class_ || $declaration instanceof Node\Stmt\Trait_ || $declaration instanceof Node\Stmt\Enum_;
        $parameterType = $isTyped ? TreeTypeReader::declaredTypeOf($method->params[0]->type, $declaration) : null;

        if ($this->isOfClass($valueType, $parameterType ?? $valueType) && $parameterType !== null) {
            return $methodTakingValue;
        }

        return null;
    }

    /**
     * Every from() call that reaches a from<Type> maker of the followed methods, by the maker as a call names it.
     *
     * @return array<string, list<array{TreeFile, StaticCall}>>
     */
    private function valueCallsIn(): array
    {
        $calls = [];

        foreach ($this->nodes->nodesOf(StaticCall::class) as [$file, $call]) {
            $methodTakingValue = $call->isPartialFunctionApplication() ? null : $this->typedMethodOf($call);

            if ($methodTakingValue !== null) {
                $calls[$methodTakingValue->target()][] = [
                    $file,
                    $call,
                ];
            }
        }

        return $calls;
    }

    /**
     * Whether the item hands the value to the property of its key, in the one array a value class is made from with
     * from() or a clone is given.
     */
    private function followArrayItem(ArrayItem $item): bool
    {
        $className = $this->builtClassOf($item);
        $constructor = $className === null ? null : $this->methods[CallTargetReader::targetOf($className, self::CONSTRUCTOR)] ?? null;
        $name = $item->key instanceof String_ ? $item->key->value : null;

        if ($constructor === null || $name === null || $item->byRef || $item->unpack) {
            return false;
        }

        foreach ($constructor->method->params as $position => $parameter) {
            $isProperty = $parameter->isPromoted() && $parameter->var instanceof Variable && $parameter->var->name === $name;

            if ($isProperty && ($this->takesValue)($parameter)) {
                $this->handOn($constructor, $parameter, $position);

                return true;
            }
        }

        return false;
    }

    /**
     * The value class the array the item stands in makes: the class whose from() it is the one argument of, or the class
     * of the object a clone of it is given; none for any other array.
     */
    private function builtClassOf(ArrayItem $item): string|null
    {
        $array = $item->getAttribute('parent');
        $argument = $array instanceof Array_ ? $array->getAttribute('parent') : null;
        $call = $argument instanceof Arg ? $argument->getAttribute('parent') : null;

        if ($call instanceof StaticCall && ! $call->isPartialFunctionApplication() && count($call->getArgs()) === 1) {
            $isValueMethod = $call->name instanceof Identifier && $call->name->toString() === self::VALUE_METHOD;

            if ($isValueMethod) {
                return $this->valueTypes->typeOf($call);
            }

            return null;
        }

        $isClone = $call instanceof FuncCall && $call->name instanceof Name && $call->name->toLowerString() === self::CLONE_FUNCTION;
        $arguments = $isClone && ! $call->isPartialFunctionApplication() ? $call->getArgs() : [];
        $isWith = count($arguments) === 2 && $arguments[1] === $argument;

        if ($isWith) {
            return $this->valueTypes->typeOf($arguments[0]->value);
        }

        return null;
    }

    /**
     * Whether the get hook hands the value to its property, one with a single hook that no followed code reads by its
     * name, which then joins the chain.
     */
    private function followHook(PropertyHook $hook): bool
    {
        $property = $hook->getAttribute('parent');
        $isGetter = $hook->name->toLowerString() === self::GET_HOOK && $hook->body instanceof Expr;
        $isSingle = $property instanceof Property && count($property->hooks) === 1 && count($property->props) === 1;
        $name = $isSingle ? $property->props[0]->name->toString() : null;
        $className = TreeMethod::classOf($hook)?->namespacedName?->toString();
        $file = $className === null ? null : $this->tree->declaringFileOf($className);

        if (! $isGetter || $name === null || $file === null || $this->isReadOn($className, $name) || ! ($this->takesValue)($property)) {
            return false;
        }

        if (($this->joinsChain)($property)) {
            $this->properties[] = [
                $file,
                $property,
            ];
        }

        return true;
    }

    /**
     * Whether followed code may read the property of the class: a read of its name on $this in the class, on an object
     * of the class or one below it, or on an object the tree cannot type.
     */
    private function isReadOn(string $className, string $name): bool
    {
        foreach ($this->propertyReads[$name] ?? [] as [, $read]) {
            $isObjectVariable = $read->var instanceof Variable && $read->var->name === 'this';
            $readerClass = TreeMethod::classOf($read)?->namespacedName?->toString();
            $type = $isObjectVariable ? $readerClass : $this->valueTypes->typeOf($read->var);

            if ($type === null || $this->isOfClass($type, $className)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Adds the parameter the value is handed to to the chain, when it joins it.
     */
    private function handOn(TreeMethod $method, Param $parameter, int $position): void
    {
        if (($this->joinsChain)($parameter)) {
            $this->pending[] = new FlowParameter($method->file, $method->class, $method->className, $method->method, $parameter, $position);
        }
    }

    /**
     * Every read of a property by a plain name in the followed files, by the name, with its file.
     *
     * @return array<string, list<array{TreeFile, PropertyFetch|NullsafePropertyFetch}>>
     */
    private function propertyReadsIn(): array
    {
        $reads = [];

        $fetches = [
            ...$this->nodes->nodesOf(PropertyFetch::class),
            ...$this->nodes->nodesOf(NullsafePropertyFetch::class),
        ];

        foreach ($fetches as [$file, $fetch]) {
            if ($fetch->name instanceof Identifier && ($this->isFollowedFile)($file)) {
                $reads[$fetch->name->toString()][] = [
                    $file,
                    $fetch,
                ];
            }
        }

        return $reads;
    }
}
