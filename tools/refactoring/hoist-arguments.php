<?php

declare(strict_types=1);

/*
 * Moves the inline arguments the inline argument check finds into local variables just before their statement, named
 * after the parameter they fill. A move that would change what runs, or one with no good name, is listed instead.
 *
 *   php tools/refactoring/hoist-arguments.php [--apply] [--names=<file>] <file or folder>...
 *       --names reads lines of "<file>:<line> <name>": the name an argument on that line takes before any other.
 */

require_once __DIR__.'/../../vendor/autoload.php';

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
use Tests\Architecture\Support\InlineArgumentScan;
use Tests\Support\ScanCache\ParsedFile;

// Parameter and method names that say nothing about the value, so the variable is not named after them.
const VAGUE_NAMES = [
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

// Static calls that make an instance of their class, so the variable is named after the class.
const FACTORIES = [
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

// Functions that hand back the list they are given in another shape, so the list keeps its name.
const WRAPPERS = [
    'array_values',
    'array_unique',
    'array_reverse',
    'iterator_to_array',
    'array_filter',
    'array_merge',
];

// A name made of a verb and what follows it, such as withoutDropped or skippedBy, which no value is named for.
const ACTION_NAME = '/^(with|without|to|is|has|can|should|apply|skip|skipped|resolve|make|build|render|find|read|write|run|start|stop|check|ensure|load|save|create|update|delete|remove|add|set|register|parse|format|describe|handle|map|filter|merge|split|join|ask|tell|send|open|close)([A-Z]|$)/';

const PASS_LIMIT = 8;

const LINE_LIMIT = 120;

$isApplying = in_array('--apply', $argv, true);
$selectedNames = selectedNamesIn($argv);
$paths = array_values(array_filter(array_slice($argv, 1), fn (string $argument) => ! str_starts_with($argument, '--')));
$moved = 0;
$listed = [];

foreach (phpFilesIn($paths) as $file) {
    for ($pass = 0; $pass < PASS_LIMIT; $pass++) {
        [$changed, $skipped, $count] = hoistIn($file, (string) file_get_contents($file), $selectedNames);
        $listed[$file] = $skipped;
        $moved += $count;

        if ($count === 0 || ! $isApplying) {
            break;
        }

        file_put_contents($file, $changed);
    }
}

foreach ($listed as $file => $skipped) {
    foreach ($skipped as $line) {
        echo "{$file}:{$line}\n";
    }
}

$listedCount = array_sum(array_map('count', $listed));
echo ($isApplying ? 'moved ' : 'would move ')."{$moved} arguments; {$listedCount} listed to fix by hand\n";

/**
 * Fixes what InlineArgumentsTest finds.
 *
 * The names chosen by hand, by file and line, from the file --names gives.
 *
 * @param  list<string>  $arguments
 * @return array<string, string>
 */
function selectedNamesIn(array $arguments): array
{
    $option = array_values(array_filter($arguments, fn (string $argument) => str_starts_with($argument, '--names=')));

    if ($option === []) {
        return [];
    }

    $names = [];
    $lines = file(substr($option[0], strlen('--names=')), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

    foreach ($lines as $line) {
        [$location, $name] = preg_split('/\s+/', trim($line), 2) + [1 => ''];
        $names[$location] = $name;
    }

    return $names;
}

/**
 * @param  list<string>  $paths
 * @return list<string>
 */
function phpFilesIn(array $paths): array
{
    $files = [];

    foreach ($paths as $path) {
        if (is_file($path)) {
            $files[] = $path;

            continue;
        }

        $found = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));

        foreach ($found as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
    }

    sort($files);

    return $files;
}

/**
 * The code with every safe inline argument of this pass moved, the lines of the ones left for a hand, and how many
 * moved. An argument inside another argument of the same pass waits for the next pass.
 *
 * @return array{string, list<string>, int}
 */
/**
 * @param  array<string, string>  $selectedNames
 */
function hoistIn(string $file, string $code, array $selectedNames = []): array
{
    $statements = ParsedFile::fromCode($file, $code)->statements;

    $found = InlineArgumentScan::inlineArgumentsIn($statements);
    $byStatement = [];
    $skipped = [];
    $taken = [];
    $movedArguments = [];
    $count = 0;

    foreach ($found as $each) {
        $argument = $each['argument'];

        if (isInsideAnother($argument, $found) || isset($movedArguments[spl_object_id($argument)])) {
            continue;
        }

        $statement = statementOf($argument);
        $function = $statement === null ? null : functionOf($statement);
        [$reason, $previous] = $statement === null || $function === null
            ? [
                'not in a statement of a function',
                [],
            ]
            : unsafeReason($argument, $statement, $byStatement);
        $names = $reason === null ? namesFor([
            ...$previous,
            $argument,
        ], $function, $taken, selectedFor($file, $selectedNames)) : null;

        if ($reason !== null || $names === null) {
            $call = $argument->getAttribute('parent');
            $wanted = $call instanceof CallLike ? parameterNameOf($argument, $call) : null;
            $skipped[] = $argument->getStartLine()."\t".($reason ?? 'no good name (parameter: '.($wanted ?? 'unknown').')')."\t".$each['fault'];

            continue;
        }

        foreach ([
            ...$previous,
            $argument,
        ] as $index => $moving) {
            $taken[spl_object_id($function)][$names[$index]] = true;
            $movedArguments[spl_object_id($moving)] = true;
            $byStatement[spl_object_id($statement)]['statement'] = $statement;
            $byStatement[spl_object_id($statement)]['moves'][] = [
                'argument' => $moving,
                'name' => $names[$index],
            ];
            $count++;
        }
    }

    return [
        applyMoves($code, $byStatement),
        $skipped,
        $count,
    ];
}

/**
 * @param  list<array{argument: Arg, call: CallLike, fault: string}>  $found
 */
function isInsideAnother(Arg $argument, array $found): bool
{
    foreach ($found as $other) {
        $outer = $other['argument'];

        if ($outer !== $argument && $outer->getStartFilePos() <= $argument->getStartFilePos()
            && $outer->getEndFilePos() >= $argument->getEndFilePos()) {
            return true;
        }
    }

    return false;
}

function statementOf(Node $node): Stmt|null
{
    while ($node !== null && ! $node instanceof Stmt) {
        $node = $node->getAttribute('parent');
    }

    if ($node instanceof Stmt\Expression || $node instanceof Stmt\Return_) {
        return $node;
    }

    return null;
}

function functionOf(Node $node): FunctionLike|null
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

/**
 * Why moving the argument before its statement would change what runs, or null when it would not, with the earlier
 * arguments that must move with it: an argument after another that may act moves once that one moves first, but an
 * argument that sits where it may never run, or after a receiver that may act, stays.
 *
 * @param  array<int, array{statement: Stmt, moves: list<array{argument: Arg, name: string}>}>  $byStatement
 * @return array{string|null, list<Arg>}
 */
function unsafeReason(Arg $argument, Stmt $statement, array $byStatement): array
{
    $moved = array_map(fn (array $move) => $move['argument'], $byStatement[spl_object_id($statement)]['moves'] ?? []);
    $previousLevels = [];
    $child = $argument;
    $node = $argument->getAttribute('parent');

    while ($node !== $statement) {
        $reason = locationReason($node);

        if ($reason !== null) {
            return [
                $reason,
                [],
            ];
        }

        $level = [];

        foreach (evaluatedBefore($node, $child) as $previous) {
            if (isPure($previous) || in_array($previous, $moved, true)) {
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
function locationReason(Node $node): string|null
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
 * @return list<Node>
 */
function evaluatedBefore(Node $node, Node $child): array
{
    if ($node instanceof Expr\Assign) {
        if ($child === $node->expr && ! isPure($node->var)) {
            return [$node->var];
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

        if ($piece instanceof Node) {
            $before[] = $piece;
        }
    }

    return $before;
}

function isPure(Node $node): bool
{
    return match (true) {
        $node instanceof Arg => isPure($node->value),
        $node instanceof Node\ArrayItem => isPure($node->value) && ($node->key === null || isPure($node->key)),
        $node instanceof Node\Name, $node instanceof Node\Identifier, $node instanceof Node\Scalar,
        $node instanceof Expr\ConstFetch, $node instanceof Expr\ClassConstFetch, $node instanceof Expr\Closure,
        $node instanceof Expr\ArrowFunction => true,
        $node instanceof Expr\Variable => is_string($node->name),
        $node instanceof Expr\PropertyFetch => isPure($node->var) && $node->name instanceof Node\Identifier,
        $node instanceof Expr\StaticPropertyFetch => $node->class instanceof Node\Name,
        $node instanceof Expr\Array_ => array_all($node->items, fn (Node $item) => isPure($item)),
        $node instanceof Expr\ArrayDimFetch => isPure($node->var) && ($node->dim === null || isPure($node->dim)),
        $node instanceof Expr\UnaryMinus, $node instanceof Expr\BooleanNot,
        $node instanceof Expr\Cast => isPure($node->expr),
        default => false,
    };
}

/**
 * The names chosen by hand for the file, by line.
 *
 * @param  array<string, string>  $selectedNames
 * @return array<int, string>
 */
function selectedFor(string $file, array $selectedNames): array
{
    $selected = [];

    foreach ($selectedNames as $location => $name) {
        [$path, $line] = explode(':', $location) + [1 => '0'];

        if (str_ends_with($file, $path)) {
            $selected[(int) $line] = $name;
        }
    }

    return $selected;
}

/**
 * A name for each argument in order, none taken twice, or null when one of them has no good name.
 *
 * @param  list<Arg>  $arguments
 * @param  array<int, array<string, true>>  $taken
 * @param  array<int, string>  $selected  a name chosen by hand for the argument on each line
 * @return list<string>|null
 */
function namesFor(array $arguments, FunctionLike $function, array $taken, array $selected = []): array|null
{
    $names = [];

    foreach ($arguments as $argument) {
        $call = $argument->getAttribute('parent');
        $name = $selected[$argument->getStartLine()] ?? ($call instanceof CallLike ? nameFor($argument, $call, $function, $taken) : null);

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
 * @param  array<int, array<string, true>>  $taken
 */
function nameFor(Arg $argument, CallLike $call, FunctionLike $function, array $taken): string|null
{
    $used = [
        ...variablesOf($function),
        ...($taken[spl_object_id($function)] ?? []),
    ];

    $parameterName = parameterNameOf($argument, $call);
    $keyName = keyNameOf($argument->value);

    foreach ([
        $parameterName,
        $keyName,
        valueNameOf($argument->value),
    ] as $candidate) {
        $isVague = $candidate !== $keyName && in_array($candidate, VAGUE_NAMES, true);

        if ($candidate !== null && ! $isVague && ! isset($used[$candidate])) {
            return $candidate;
        }
    }

    return null;
}

/**
 * @return array<string, true>
 */
function variablesOf(FunctionLike $function): array
{
    $names = [];

    foreach (new NodeFinder()->findInstanceOf([$function], Expr\Variable::class) as $variable) {
        if (is_string($variable->name)) {
            $names[$variable->name] = true;
        }
    }

    return $names;
}

function parameterNameOf(Arg $argument, CallLike $call): string|null
{
    if ($argument->name !== null) {
        return $argument->name->toString();
    }

    $parameters = parametersOf($call);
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
 * @return list<ReflectionParameter>|null
 */
function parametersOf(CallLike $call): array|null
{
    try {
        return match (true) {
            $call instanceof FuncCall && $call->name instanceof Node\Name => functionOfName($call->name)?->getParameters(),
            $call instanceof New_ && $call->class instanceof Node\Name => constructorOf(classOf($call->class, $call)),
            $call instanceof StaticCall && $call->class instanceof Node\Name && $call->name instanceof Node\Identifier => new ReflectionMethod(classOf($call->class, $call), $call->name->toString())->getParameters(),
            $call instanceof MethodCall => methodOf($call)?->getParameters(),
            default => null,
        };
    } catch (ReflectionException|Error) {
        return null;
    }
}

/**
 * @return list<ReflectionParameter>|null
 */
function constructorOf(string $class): array|null
{
    return new ReflectionClass($class)->getConstructor()?->getParameters();
}

function functionOfName(Node\Name $name): ReflectionFunction|null
{
    $namespaced = $name->getAttribute('namespacedName');
    $candidates = array_filter([$namespaced instanceof Node\Name ? $namespaced->toString() : null, $name->toString()]);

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
function classOf(Node\Name $name, Node $at): string
{
    if (in_array(strtolower($name->toString()), ['self', 'static'], true)) {
        return enclosingClassOf($at);
    }

    $resolved = $name->getAttribute('resolvedName');

    if ($resolved instanceof Node\Name) {
        return $resolved->toString();
    }

    return $name->toString();
}

function enclosingClassOf(Node $node): string
{
    while ($node !== null && ! $node instanceof Stmt\ClassLike) {
        $node = $node->getAttribute('parent');
    }

    $name = $node instanceof Stmt\ClassLike ? $node->namespacedName : null;

    if ($name instanceof Node\Name) {
        return $name->toString();
    }

    throw new ReflectionException('The call is in no class.');
}

/**
 * The method a call on $this or on a typed property of $this calls.
 */
function methodOf(MethodCall $call): ReflectionMethod|null
{
    $method = $call->name instanceof Node\Identifier ? $call->name->toString() : null;
    $receiver = $call->var;

    if ($method === null) {
        return null;
    }

    if (isThis($receiver)) {
        return new ReflectionMethod(enclosingClassOf($call), $method);
    }

    if (! $receiver instanceof Expr\PropertyFetch || ! isThis($receiver->var) || ! $receiver->name instanceof Node\Identifier) {
        return null;
    }

    $type = new ReflectionProperty(enclosingClassOf($call), $receiver->name->toString())->getType();
    $isClass = $type instanceof ReflectionNamedType && ! $type->isBuiltin();

    if ($isClass) {
        return new ReflectionMethod($type->getName(), $method);
    }

    return null;
}

function isThis(Expr $value): bool
{
    return $value instanceof Expr\Variable && $value->name === 'this';
}

/**
 * The name a read gives its value: an accessor called with a key first, such as $arguments->optionalText('body') or
 * $arguments->enum('type', PlanType::class), reads that key, so the key in camel case names it.
 */
function keyNameOf(Expr $value): string|null
{
    $arguments = $value instanceof MethodCall && ! $value->isFirstClassCallable() ? $value->getArgs() : [];
    $key = $arguments === [] ? null : $arguments[0]->value;

    if (! $key instanceof Node\Scalar\String_ || preg_match('/^[a-z][a-z0-9]*(_[a-z0-9]+)*$/', $key->value) !== 1) {
        return null;
    }

    return lcfirst(str_replace('_', '', ucwords($key->value, '_')));
}

/**
 * A name for the value itself: the method a call makes, without get, or the class a static factory makes.
 */
function valueNameOf(Expr $value): string|null
{
    if ($value instanceof FuncCall && $value->name instanceof Node\Name && ! $value->isFirstClassCallable()) {
        return pipelineNameOf($value);
    }

    $method = ($value instanceof MethodCall || $value instanceof Expr\NullsafeMethodCall || $value instanceof StaticCall)
        && $value->name instanceof Node\Identifier ? $value->name->toString() : null;

    if ($method === null) {
        return null;
    }

    $makesItsClass = $value instanceof StaticCall && $value->class instanceof Node\Name
        && in_array($method, FACTORIES, true)
        && ! in_array(strtolower($value->class->toString()), ['self', 'static', 'parent'], true);

    $isFromFactory = $value instanceof StaticCall && $value->class instanceof Node\Name && str_starts_with($method, 'from')
        && ! in_array(strtolower($value->class->toString()), ['self', 'static', 'parent'], true);

    if ($makesItsClass || $isFromFactory) {
        return lcfirst($value->class->getLast());
    }

    if (str_starts_with($method, 'get') && strlen($method) > 3) {
        return lcfirst(substr($method, 3));
    }

    return preg_replace('/(?<=[a-z])(Of|For)$/', '', $method) ?? $method;
}

/**
 * A name for a list a function call makes: a wrapper such as array_values($tree->nodes) keeps the name of what it
 * wraps, and array_map(fn (Agent $agent) => $agent->id, ...) is named for what it maps to, agentIds.
 */
function pipelineNameOf(FuncCall $call): string|null
{
    $function = strtolower($call->name->getLast());
    $arguments = $call->getArgs();

    if (in_array($function, WRAPPERS, true) && $arguments !== []) {
        $wrapped = $arguments[0]->value;

        if ($wrapped instanceof FuncCall && $wrapped->name instanceof Node\Name && ! $wrapped->isFirstClassCallable()) {
            return pipelineNameOf($wrapped);
        }

        return nameOfValue($wrapped);
    }

    $mapper = $function === 'array_map' && $arguments !== [] ? $arguments[0]->value : null;

    if (! $mapper instanceof Expr\ArrowFunction || count($mapper->params) !== 1) {
        return null;
    }

    $mapped = nameOfValue($mapper->expr);
    $parameter = $mapper->params[0];
    $type = $parameter->type instanceof Node\Name ? lcfirst($parameter->type->getLast()) : null;
    $readsItsParameter = ($mapper->expr instanceof Expr\PropertyFetch || $mapper->expr instanceof MethodCall)
        && $mapper->expr->var instanceof Expr\Variable && $mapper->expr->var->name === $parameter->var->name;

    if ($mapped === null || ! $readsItsParameter) {
        return null;
    }

    $plural = plural($mapped);
    $needsItsType = in_array($mapped, ['id', 'key', 'name', 'label', 'number', 'value', 'type'], true);

    if ($needsItsType && $type !== null) {
        return $type.ucfirst($plural);
    }

    return $plural;
}

/**
 * The name a plain value already carries: a variable, the property it reads, or the method it calls without get.
 */
function nameOfValue(Expr $value): string|null
{
    $name = match (true) {
        $value instanceof Expr\Variable && is_string($value->name) => $value->name,
        ($value instanceof Expr\PropertyFetch || $value instanceof Expr\NullsafePropertyFetch)
            && $value->name instanceof Node\Identifier => $value->name->toString(),
        ($value instanceof MethodCall || $value instanceof Expr\NullsafeMethodCall) && $value->name instanceof Node\Identifier => $value->name->toString(),
        default => null,
    };

    $name = $name === null ? null : lcfirst(str_replace('_', '', ucwords($name, '_')));
    $name = $name !== null && str_starts_with($name, 'get') && strlen($name) > 3 ? lcfirst(substr($name, 3)) : $name;
    $name = $name === null ? null : preg_replace('/(?<=[a-z])(In|Of|For)$/', '', $name);

    // A name that starts with a verb says what is done, not what the value is.
    $isAction = $name !== null && preg_match(ACTION_NAME, $name) === 1;

    if ($name === null || $isAction || in_array($name, VAGUE_NAMES, true)) {
        return null;
    }

    return $name;
}

/**
 * The plural of a name in plain English: a name already ending in a single s is taken as plural.
 */
function plural(string $name): string
{
    return match (true) {
        preg_match('/(ss|x|ch|sh)$/', $name) === 1 => $name.'es',
        str_ends_with($name, 's') => $name,
        preg_match('/[^aeiou]y$/', $name) === 1 => substr($name, 0, -1).'ies',
        default => $name.'s',
    };
}

/**
 * The code with each statement's arguments replaced by their variables and the assignments put before the statement,
 * in the order the arguments ran.
 *
 * @param  array<int, array{statement: Stmt, moves: list<array{argument: Arg, name: string}>}>  $byStatement
 */
function applyMoves(string $code, array $byStatement): string
{
    $edits = [];

    foreach ($byStatement as $group) {
        $statementStart = $group['statement']->getStartFilePos();
        $indent = lineIndentAt($code, $statementStart);
        $assignments = '';

        $moves = $group['moves'];
        usort($moves, fn (array $one, array $two) => $one['argument']->getStartFilePos() <=> $two['argument']->getStartFilePos());

        foreach ($moves as $move) {
            $value = $move['argument']->value;
            $start = $value->getStartFilePos();
            $text = substr($code, $start, $value->getEndFilePos() - $start + 1);
            $assignment = '$'.$move['name'].' = '.oneLine($value, $text, $indent.'$'.$move['name'].' = ');
            $assignment = str_ends_with($assignment, ' = ') ? $assignment.dedented($text, lineIndentAt($code, $start), $indent) : $assignment;
            $assignments .= $assignment.";\n".$indent;
            $edits[] = [
                $start,
                $value->getEndFilePos() + 1,
                '$'.$move['name'],
            ];
        }

        $edits[] = [
            $statementStart,
            $statementStart,
            $assignments,
        ];
    }

    usort($edits, fn (array $one, array $two) => [
        $two[0],
        $two[1],
    ] <=> [
        $one[0],
        $one[1],
    ]);

    foreach ($edits as [$start, $end, $replacement]) {
        $code = substr($code, 0, $start).$replacement.substr($code, $end);
    }

    return $code;
}

/**
 * The call written on one line when it fits within the line limit there, or nothing: a new object keeps one argument
 * per line, and a call holding a closure or a nested list keeps its lines.
 */
function oneLine(Expr $value, string $text, string $prefix): string
{
    $keepsItsLines = new NodeFinder()->findFirst([$value], fn (Node $node) => $node instanceof Expr\Closure
        || $node instanceof Expr\ArrowFunction || $node instanceof Expr\Match_
        || ($node instanceof Node\Scalar && $node->getEndLine() > $node->getStartLine())) !== null;

    if ($value instanceof New_ || $keepsItsLines || str_contains($text, '//') || str_contains($text, '/*')) {
        return '';
    }

    // The written text is joined, never printed again, so every literal stays as it was written.
    $joined = (string) preg_replace([
        '/,\s*\n\s*([)\]])/',
        '/([(\[])\s*\n\s*/',
        '/\s*\n\s*([)\]])/',
        '/\s*\n\s*/',
    ], [
        '$1',
        '$1',
        '$1',
        ' ',
    ], $text);

    if (strlen($prefix.$joined) + 1 <= LINE_LIMIT) {
        return $joined;
    }

    return '';
}

function lineIndentAt(string $code, int $position): string
{
    $lineStart = strrpos(substr($code, 0, $position), "\n");
    $lineStart = $lineStart === false ? 0 : $lineStart + 1;
    preg_match('/^[ \t]*/', substr($code, $lineStart), $indent);

    return $indent[0];
}

/**
 * The text of a value moved from a line indented $from to a statement indented $to: its later lines shift by the same
 * amount.
 */
function dedented(string $text, string $from, string $to): string
{
    $lines = explode("\n", $text);

    foreach (array_slice(array_keys($lines), 1) as $index) {
        $line = $lines[$index];
        $lines[$index] = str_starts_with($line, $from) ? $to.substr($line, strlen($from)) : $line;
    }

    return implode("\n", $lines);
}
