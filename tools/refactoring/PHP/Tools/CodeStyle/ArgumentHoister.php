<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Error;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use ReflectionClass;
use ReflectionException;
use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionProperty;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\InlineArgumentScan;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what InlineArgumentsTest finds: moves the inline arguments into local variables just before their statement,
 * named after the parameter they fill. A move that would change what runs, or one with no good name, is listed on the
 * error output instead. Lines "<file>:<line> <name>" of a --list file give the name an argument on that line takes.
 */
final class ArgumentHoister extends RefactorTool implements ArgumentReceiver
{
    /**
     * Parameter and method names that say nothing about the value, so the variable is not named after them.
     */
    private const array VAGUE_NAMES = [
        'array',
        'arrays',
        'value',
        'values',
        'string',
        'callback',
        'data',
        'item',
        'items',
        'input',
        'subject',
        'arg',
        'args',
        'arguments',
        'object',
        'mixed',
        'result',
        'results',
        'list',
        'collection',
        'other',
        'parameters',
        'payload',
        'get',
        'all',
        'first',
        'toArray',
        'map',
        'filter',
        'keys',
        'pluck',
        'sole',
        'find',
        'run',
        'handle',
        'with',
        'query',
        'each',
        'build',
        'make',
        'call',
        'resolve',
        'format',
        'text',
        'line',
        'lines',
        'name',
        'key',
        'id',
        'type',
        'self',
        'static',
        'parent',
        'this',
        'content',
        'body',
        'message',
        'reason',
        'job',
        'that',
        'of',
        'from',
        'for',
    ];

    /**
     * Static calls that make an instance of their class, so the variable is named after the class.
     */
    private const array FACTORIES = [
        'create',
        'from',
        'of',
        'make',
        'for',
        'new',
        'fromArray',
        'fromString',
        'with',
        'build',
    ];

    /**
     * Functions that hand back the list they are given in another shape, so the list keeps its name.
     */
    private const array WRAPPERS = [
        'array_values',
        'array_unique',
        'array_reverse',
        'iterator_to_array',
        'array_filter',
        'array_merge',
    ];

    /**
     * A name made of an action word and what follows it, such as withoutDropped or skippedBy, which no value is named for.
     */
    private const string ACTION_NAME = '/^(with|without|to|is|has|can|should|apply|skip|skipped|resolve|make|build|render|find|read|write|run|start|stop|check|ensure|load|save|create|update|delete|remove|add|set|register|parse|format|describe|handle|map|filter|merge|split|join|ask|tell|send|open|close)([A-Z]|$)/';

    // ----------[ Steps ]----------

    /**
     * @param  array<string, string>  $selectedNames  a name chosen by hand, by "file:line"
     */
    public function __construct(private readonly array $selectedNames = []) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $names = [];

        foreach ($arguments as $line) {
            [$location, $name] = preg_split('/\s+/', trim($line), 2) + [1 => ''];

            $names[$location] = $name;
        }

        return new self($names);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->hoist(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function hoist(CodebaseTree $tree): void
    {
        $holds = static fn (array $statements): bool => InlineArgumentScan::inlineArgumentsIn($statements) !== [];

        foreach ($tree->files(null, $holds) as $file) {
            $this->hoistIn($file);
        }
    }

    /**
     * Moves every safe inline argument of the file, the outer one of two nested ones first, so the inner one then
     * moves before the new statement.
     */
    private function hoistIn(TreeFile $file): void
    {
        $found = InlineArgumentScan::inlineArgumentsIn($file->statements);
        $pending = [];
        $moved = [];

        foreach ($found as $each) {
            $pending[spl_object_id($each['argument'])] = true;
        }

        foreach ($found as $each) {
            $argument = $each['argument'];

            if (isset($moved[spl_object_id($argument)]) || self::isInsideUnmoved($argument, $pending)) {
                continue;
            }

            $statement = self::statementOf($argument);
            $function = $statement === null ? null : self::functionOf($statement);

            [$reason, $previous] = $statement === null || $function === null
                ? [
                    'not in a statement of a function',
                    [],
                ]
                : self::unsafeReason($argument, $statement);

            $arguments = [
                ...$previous,
                $argument,
            ];

            $names = $reason === null ? self::namesFor($arguments, $function, [], $this->selectedFor($file)) : null;

            if ($reason !== null || $names === null) {
                $this->say($file, $each, $reason);

                continue;
            }

            foreach ($arguments as $index => $moving) {
                self::hoistArgument($statement, $moving, $names[$index]);

                $moved[spl_object_id($moving)] = true;

                unset($pending[spl_object_id($moving)]);
            }

            $file->markChanged();
        }
    }

    /**
     * Whether another inline argument that stays holds this one: it waits with it.
     *
     * @param  Arg  $argument
     * @param  array<int, true>  $pending
     * @return bool
     */
    private static function isInsideUnmoved(Arg $argument, array $pending): bool
    {
        for ($node = $argument->getAttribute('parent'); $node instanceof Node; $node = $node->getAttribute('parent')) {
            if ($node instanceof Arg && isset($pending[spl_object_id($node)])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Names the argument left in place on the error output, with why.
     *
     * @param  TreeFile  $file
     * @param  array{argument: Arg, call: CallLike, fault: string}  $each
     * @param  string|null  $reason
     */
    private function say(TreeFile $file, array $each, string|null $reason = null): void
    {
        $argument = $each['argument'];
        $call = $argument->getAttribute('parent');
        $wanted = $call instanceof CallLike ? self::parameterNameOf($argument, $call) : null;
        $why = $reason ?? 'no good name (parameter: '.($wanted ?? 'unknown').')';

        fwrite(STDERR, "{$file->path}:{$argument->getStartLine()}\t{$why}\t{$each['fault']}\n");
    }

    /**
     * The names chosen by hand for the file, by line.
     *
     * @param  TreeFile  $file
     * @return array<int, string>
     */
    private function selectedFor(TreeFile $file): array
    {
        $selected = [];

        foreach ($this->selectedNames as $location => $name) {
            [$path, $line] = explode(':', $location) + [1 => '0'];

            if (str_ends_with($file->path, $path)) {
                $selected[(int) $line] = $name;
            }
        }

        return $selected;
    }

    /**
     * Puts the argument's value in a variable assigned just before the statement, and the variable in its place.
     */
    private static function hoistArgument(Stmt $statement, Arg $argument, string $name): void
    {
        $value = $argument->value;
        $assignment = new Expr\Assign(new Expr\Variable($name), $value);
        $assigned = new Stmt\Expression($assignment);
        $container = $statement->getAttribute('parent');

        $argument->value = new Expr\Variable($name);

        $argument->value->setAttribute('parent', $argument);
        $assignment->var->setAttribute('parent', $assignment);
        $value->setAttribute('parent', $assignment);
        $assignment->setAttribute('parent', $assigned);
        $assigned->setAttribute('parent', $container);

        foreach ($container->getSubNodeNames() as $property) {
            $position = is_array($container->$property) ? array_search($statement, array_values($container->$property), true) : false;

            if ($position !== false) {
                array_splice($container->$property, $position, 0, [$assigned]);

                return;
            }
        }
    }

    /**
     * Why moving the argument before its statement would change what runs, or null when it would not, with the earlier
     * arguments that must move with it: an argument after another that may act moves once that one moves first, but an
     * argument that sits where it may never run, or after a receiver that may act, stays.
     *
     * @param  Arg  $argument
     * @param  Stmt  $statement
     * @return array{string|null, list<Arg>}
     */
    private static function unsafeReason(Arg $argument, Stmt $statement): array
    {
        $previousLevels = [];
        $child = $argument;
        $node = $argument->getAttribute('parent');

        while ($node !== $statement) {
            $reason = self::locationReason($node);

            if ($reason !== null) {
                return [
                    $reason,
                    [],
                ];
            }

            $level = [];

            foreach (self::evaluatedBefore($node, $child) as $previous) {
                if (self::isPure($previous)) {
                    continue;
                }

                if (! $previous instanceof Arg) {
                    return [
                        'after something that may act',
                        [],
                    ];
                }

                $level[] = $previous;
            }

            $previousLevels[] = $level;

            $child = $node;
            $node = $node->getAttribute('parent');
        }

        // The outer arguments run before the inner ones, so they move first.
        return [
            null,
            array_merge(...array_reverse($previousLevels)),
        ];
    }

    /**
     * Why a value inside this node may not run each time the statement does, or null when it always runs.
     */
    private static function locationReason(Node $node): string|null
    {
        return match (true) {
            $node instanceof Expr\Closure, $node instanceof Expr\ArrowFunction => 'inside a closure',
            $node instanceof Expr\Ternary, $node instanceof Expr\Match_ => 'inside a condition',
            $node instanceof Expr\BinaryOp\BooleanAnd, $node instanceof Expr\BinaryOp\BooleanOr,
            $node instanceof Expr\BinaryOp\LogicalAnd, $node instanceof Expr\BinaryOp\LogicalOr,
            $node instanceof Expr\BinaryOp\Coalesce, $node instanceof Expr\AssignOp\Coalesce => 'after a short circuit',
            $node instanceof Expr\NullsafeMethodCall, $node instanceof Expr\NullsafePropertyFetch => 'after a null-safe call',
            $node instanceof Expr\Isset_, $node instanceof Expr\Empty_, $node instanceof Expr\Yield_,
            $node instanceof Expr\YieldFrom => 'inside isset, empty or yield',
            default => null,
        };
    }

    /**
     * The parts of the node that run before its child does.
     *
     * @param  Node  $node
     * @param  Node  $child
     * @return list<Node>
     */
    private static function evaluatedBefore(Node $node, Node $child): array
    {
        if ($node instanceof Expr\Assign) {
            if ($child === $node->expr && ! self::isPure($node->var)) {
                return [
                    $node->var,
                ];
            }

            return [];
        }

        $pieces = match (true) {
            $node instanceof MethodCall => [
                $node->var,
                ...$node->args,
            ],
            $node instanceof StaticCall => [
                $node->class,
                ...$node->args,
            ],
            $node instanceof FuncCall => [
                $node->name,
                ...$node->args,
            ],
            $node instanceof New_ => [
                $node->class,
                ...$node->args,
            ],
            $node instanceof Expr\Array_ => $node->items,
            $node instanceof Expr\BinaryOp => [
                $node->left,
                $node->right,
            ],
            default => [],
        };

        $before = [];

        foreach ($pieces as $piece) {
            if ($piece === $child) {
                break;
            }

            $before[] = $piece;
        }

        return $before;
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isPure(Node $node): bool
    {
        return match (true) {
            $node instanceof Arg => self::isPure($node->value),
            $node instanceof Node\ArrayItem => self::isPure($node->value) && ($node->key === null || self::isPure($node->key)),
            $node instanceof Node\Name, $node instanceof Node\Identifier, $node instanceof Node\Scalar,
            $node instanceof Expr\ConstFetch, $node instanceof Expr\ClassConstFetch, $node instanceof Expr\Closure,
            $node instanceof Expr\ArrowFunction => true,
            $node instanceof Expr\Variable => is_string($node->name),
            $node instanceof Expr\PropertyFetch => self::isPure($node->var) && $node->name instanceof Node\Identifier,
            $node instanceof Expr\StaticPropertyFetch => $node->class instanceof Node\Name,
            $node instanceof Expr\Array_ => array_all($node->items, self::isPure(?)),
            $node instanceof Expr\ArrayDimFetch => self::isPure($node->var) && ($node->dim === null || self::isPure($node->dim)),
            $node instanceof Expr\UnaryMinus, $node instanceof Expr\BooleanNot,
            $node instanceof Expr\Cast => self::isPure($node->expr),
            default => false,
        };
    }

    /**
     * A name for each argument in order, none taken twice, or null when one of them has no good name.
     *
     * @param  list<Arg>  $arguments
     * @param  FunctionLike  $function
     * @param  array<int, array<string, true>>  $taken
     * @param  array<int, string>  $selected  a name chosen by hand for the argument on each line
     * @return list<string>|null
     */
    private static function namesFor(array $arguments, FunctionLike $function, array $taken, array $selected = []): array|null
    {
        $names = [];

        foreach ($arguments as $argument) {
            $call = $argument->getAttribute('parent');
            $name = $selected[$argument->getStartLine()] ?? ($call instanceof CallLike ? self::nameFor($argument, $call, $function, $taken) : null);

            if ($name === null) {
                return null;
            }

            $names[] = $name;

            $taken[spl_object_id($function)][$name] = true;
        }

        return $names;
    }

    /**
     * The variable name for the argument: the parameter it fills when that name says something, else the method it calls,
     * or the class a factory makes; null when none says what the value is or the name is taken in the function.
     *
     * @param  Arg  $argument
     * @param  CallLike  $call
     * @param  FunctionLike  $function
     * @param  array<int, array<string, true>>  $taken
     * @return string|null
     */
    private static function nameFor(Arg $argument, CallLike $call, FunctionLike $function, array $taken): string|null
    {
        $used = [
            ...self::variablesOf($function),
            ...($taken[spl_object_id($function)] ?? []),
        ];

        $parameterName = self::parameterNameOf($argument, $call);
        $keyName = self::keyNameOf($argument->value);

        foreach ([
            $parameterName,
            $keyName,
            self::valueNameOf($argument->value),
        ] as $candidate) {
            $isVague = $candidate !== $keyName && in_array($candidate, self::VAGUE_NAMES, true);

            if ($candidate !== null && ! $isVague && ! isset($used[$candidate])) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param  FunctionLike  $function
     * @return array<string, true>
     */
    private static function variablesOf(FunctionLike $function): array
    {
        $names = [];

        foreach (new NodeFinder()->findInstanceOf([$function], Expr\Variable::class) as $variable) {
            if (is_string($variable->name)) {
                $names[$variable->name] = true;
            }
        }

        return $names;
    }

    /**
     * @param  Arg  $argument
     * @param  CallLike  $call
     * @return string|null
     */
    private static function parameterNameOf(Arg $argument, CallLike $call): string|null
    {
        if ($argument->name !== null) {
            return $argument->name->toString();
        }

        $parameters = self::parametersOf($call);
        $position = array_search($argument, $call->getArgs(), true);

        if ($parameters === null || $parameters === [] || $position === false) {
            return null;
        }

        $parameter = $parameters[$position] ?? $parameters[array_key_last($parameters)];

        if (isset($parameters[$position]) || $parameter->isVariadic()) {
            return $parameter->getName();
        }

        return null;
    }

    /**
     * @param  CallLike  $call
     * @return list<ReflectionParameter>|null
     */
    private static function parametersOf(CallLike $call): array|null
    {
        try {
            return match (true) {
                $call instanceof FuncCall && $call->name instanceof Node\Name => self::functionOfName($call->name)?->getParameters(),
                $call instanceof New_ && $call->class instanceof Node\Name => self::constructorOf(self::classOf($call->class, $call)),
                $call instanceof StaticCall && $call->class instanceof Node\Name && $call->name instanceof Node\Identifier => new ReflectionMethod(self::classOf($call->class, $call), $call->name->toString())->getParameters(),
                $call instanceof MethodCall => self::methodOf($call)?->getParameters(),
                default => null,
            };
        } catch (ReflectionException|Error) {
            return null;
        }
    }

    /**
     * @param  string  $class
     * @return list<ReflectionParameter>|null
     */
    private static function constructorOf(string $class): array|null
    {
        return new ReflectionClass(self::loadedClassOf($class))->getConstructor()?->getParameters();
    }

    /**
     * @param  Node\Name  $name
     * @return ReflectionFunction|null
     */
    private static function functionOfName(Node\Name $name): ReflectionFunction|null
    {
        $namespaced = $name->getAttribute('namespacedName');

        $candidates = array_filter([
            $namespaced instanceof Node\Name ? $namespaced->toString() : null,
            $name->toString(),
        ]);

        foreach ($candidates as $candidate) {
            if (function_exists($candidate)) {
                return new ReflectionFunction($candidate);
            }
        }

        return null;
    }

    /**
     * The class a written name means: the resolved name, or the class the call sits in for self and static.
     */
    private static function classOf(Node\Name $name, Node $at): string
    {
        if (in_array(strtolower($name->toString()), ['self', 'static'], true)) {
            return self::enclosingClassOf($at);
        }

        $resolved = $name->getAttribute('resolvedName');

        if ($resolved instanceof Node\Name) {
            return $resolved->toString();
        }

        return $name->toString();
    }

    /**
     * @param  Node  $node
     * @return class-string
     */
    private static function enclosingClassOf(Node $node): string
    {
        while ($node !== null && ! $node instanceof Stmt\ClassLike) {
            $node = $node->getAttribute('parent');
        }

        $name = $node instanceof Stmt\ClassLike ? $node->namespacedName : null;

        if ($name instanceof Node\Name) {
            return self::loadedClassOf($name->toString());
        }

        throw new ReflectionException('The call is in no class.');
    }

    /**
     * The name as a class that loads, refused like reflection refuses a class it cannot find.
     *
     * @param  string  $name
     * @return class-string
     */
    private static function loadedClassOf(string $name): string
    {
        if (class_exists($name) || interface_exists($name) || trait_exists($name)) {
            return $name;
        }

        throw new ReflectionException("Class \"{$name}\" does not exist");
    }

    /**
     * The method a call on $this or on a typed property of $this calls.
     */
    private static function methodOf(MethodCall $call): ReflectionMethod|null
    {
        $method = $call->name instanceof Node\Identifier ? $call->name->toString() : null;
        $receiver = $call->var;

        if ($method === null) {
            return null;
        }

        if (self::isCurrent($receiver)) {
            return new ReflectionMethod(self::enclosingClassOf($call), $method);
        }

        if (! $receiver instanceof Expr\PropertyFetch || ! self::isCurrent($receiver->var) || ! $receiver->name instanceof Node\Identifier) {
            return null;
        }

        $type = new ReflectionProperty(self::enclosingClassOf($call), $receiver->name->toString())->getType();
        $isClass = $type instanceof ReflectionNamedType && ! $type->isBuiltin();

        if ($isClass) {
            return new ReflectionMethod($type->getName(), $method);
        }

        return null;
    }

    /**
     * @param  Expr  $value
     * @return bool
     */
    private static function isCurrent(Expr $value): bool
    {
        return $value instanceof Expr\Variable && $value->name === 'this';
    }

    /**
     * The name a read gives its value: an accessor called with a key first, such as $arguments->optionalText('body') or
     * $arguments->enum('type', PlanType::class), reads that key, so the key in camel case names it.
     */
    private static function keyNameOf(Expr $value): string|null
    {
        $arguments = $value instanceof MethodCall && ! $value->isPartialFunctionApplication() ? $value->getArgs() : [];
        $key = $arguments === [] ? null : $arguments[0]->value;

        if (! $key instanceof Node\Scalar\String_ || preg_match('/^[a-z][a-z0-9]*(_[a-z0-9]+)*$/', $key->value) !== 1) {
            return null;
        }

        return lcfirst(Str::remove('_', ucwords($key->value, '_')));
    }

    /**
     * A name for the value itself: the method a call makes, without get, or the class a static factory makes.
     */
    private static function valueNameOf(Expr $value): string|null
    {
        if ($value instanceof FuncCall && $value->name instanceof Node\Name && ! $value->isPartialFunctionApplication()) {
            return self::pipelineNameOf($value);
        }

        $method = ($value instanceof MethodCall || $value instanceof Expr\NullsafeMethodCall || $value instanceof StaticCall)
            && $value->name instanceof Node\Identifier ? $value->name->toString() : null;

        if ($method === null) {
            return null;
        }

        $madeClass = self::madeClassOf($value);
        $isFactory = in_array($method, self::FACTORIES, true) || str_starts_with($method, 'from');

        if ($madeClass !== null && $isFactory) {
            return lcfirst($madeClass->getLast());
        }

        if (str_starts_with($method, 'get') && strlen($method) > 3) {
            return lcfirst(substr($method, 3));
        }

        return preg_replace('/(?<=[a-z])(Of|For)$/', '', $method) ?? $method;
    }

    /**
     * The class a static call names, none for a call on self, static or parent and for any other value.
     */
    private static function madeClassOf(Expr $value): Node\Name|null
    {
        $class = $value instanceof StaticCall && $value->class instanceof Node\Name ? $value->class : null;
        $isOwnClass = $class !== null && in_array(strtolower($class->toString()), ['self', 'static', 'parent'], true);

        return $isOwnClass ? null : $class;
    }

    /**
     * A name for a list a function call makes: a wrapper such as array_values($tree->nodes) keeps the name of what it
     * wraps, and array_map(fn (Agent $agent) => $agent->id, ...) is named for what it maps to, agentIds.
     */
    private static function pipelineNameOf(FuncCall $call): string|null
    {
        if (! $call->name instanceof Node\Name) {
            return null;
        }

        $function = strtolower($call->name->getLast());
        $arguments = $call->getArgs();

        if (in_array($function, self::WRAPPERS, true) && $arguments !== []) {
            $wrapped = $arguments[0]->value;

            if ($wrapped instanceof FuncCall && $wrapped->name instanceof Node\Name && ! $wrapped->isPartialFunctionApplication()) {
                return self::pipelineNameOf($wrapped);
            }

            return self::nameOfValue($wrapped);
        }

        $mapper = $function === 'array_map' && $arguments !== [] ? $arguments[0]->value : null;

        if (! $mapper instanceof Expr\ArrowFunction || count($mapper->params) !== 1) {
            return null;
        }

        $mapped = self::nameOfValue($mapper->expr);
        $parameter = $mapper->params[0];
        $type = $parameter->type instanceof Node\Name ? lcfirst($parameter->type->getLast()) : null;

        $readsItsParameter = ($mapper->expr instanceof Expr\PropertyFetch || $mapper->expr instanceof MethodCall)
            && $mapper->expr->var instanceof Expr\Variable && $parameter->var instanceof Expr\Variable
            && $mapper->expr->var->name === $parameter->var->name;

        if ($mapped === null || ! $readsItsParameter) {
            return null;
        }

        $plural = self::plural($mapped);
        $needsItsType = in_array($mapped, ['id', 'key', 'name', 'label', 'number', 'value', 'type'], true);

        if ($needsItsType && $type !== null) {
            return $type.ucfirst($plural);
        }

        return $plural;
    }

    /**
     * The name a plain value already carries: a variable, the property it reads, or the method it calls without get.
     */
    private static function nameOfValue(Expr $value): string|null
    {
        $name = match (true) {
            $value instanceof Expr\Variable && is_string($value->name) => $value->name,
            ($value instanceof Expr\PropertyFetch || $value instanceof Expr\NullsafePropertyFetch)
                && $value->name instanceof Node\Identifier => $value->name->toString(),
            ($value instanceof MethodCall || $value instanceof Expr\NullsafeMethodCall) && $value->name instanceof Node\Identifier => $value->name->toString(),
            default => null,
        };

        $name = $name === null ? null : lcfirst(Str::remove('_', ucwords($name, '_')));
        $name = $name !== null && str_starts_with($name, 'get') && strlen($name) > 3 ? lcfirst(substr($name, 3)) : $name;
        $name = $name === null ? null : preg_replace('/(?<=[a-z])(In|Of|For)$/', '', $name);

        // A name that starts with an action word says what is done, not what the value is.
        $isAction = $name !== null && preg_match(self::ACTION_NAME, $name) === 1;

        if ($name === null || $isAction || in_array($name, self::VAGUE_NAMES, true)) {
            return null;
        }

        return $name;
    }

    /**
     * The plural of a name in plain English: a name already ending in a single s is taken as plural.
     */
    private static function plural(string $name): string
    {
        return match (true) {
            preg_match('/(ss|x|ch|sh)$/', $name) === 1 => $name.'es',
            str_ends_with($name, 's') => $name,
            preg_match('/[^aeiou]y$/', $name) === 1 => substr($name, 0, -1).'ies',
            default => $name.'s',
        };
    }

    /**
     * @param  Node  $node
     * @return Stmt|null
     */
    private static function statementOf(Node $node): Stmt|null
    {
        while ($node !== null && ! $node instanceof Stmt) {
            $node = $node->getAttribute('parent');
        }

        if ($node instanceof Stmt\Expression || $node instanceof Stmt\Return_) {
            return $node;
        }

        return null;
    }

    /**
     * @param  Node  $node
     * @return FunctionLike|null
     */
    private static function functionOf(Node $node): FunctionLike|null
    {
        $node = $node->getAttribute('parent');

        while ($node !== null && ! $node instanceof FunctionLike) {
            $node = $node->getAttribute('parent');
        }

        $isBlock = $node instanceof Stmt\ClassMethod || $node instanceof Stmt\Function_ || $node instanceof Expr\Closure;

        if ($isBlock) {
            return $node;
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * The hoister on a class with three calls: an argument that builds a string moves into a variable named after its
     * parameter, one with no good name stays, and a call that works nothing out is left alone; nothing is written.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'a built string argument moves into a variable named after its parameter, one with no good name and a plain call stay',
                        new ArgumentHoister(),
                        [
                            'tests/Fixtures/RefactorTools/HoistArguments/Labels.php',
                        ],
                    ),
                ];
            }
        };
    }
}
