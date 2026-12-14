<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use App\Engine\Reflection\DeclaredType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\MethodTypeReader;
use Tests\Architecture\Support\ModelFileList;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What a method does beyond its calls, for HandlerDependenciesTest to follow through the call graph: it keeps state
 * (writes a property of its object outside the constructor, or a static property), dispatches through a function
 * (event(), dispatch(), broadcast()), or reads records through a relation query of a model it holds.
 *
 * @phpstan-type MethodEffect array{kind: 'state'|'dispatch'|'read', from: string, what: string, line: int}
 *
 * @extends CodeValidator<MethodEffect>
 */
final readonly class MethodEffectScan extends CodeValidator
{
    /**
     * The functions that hand an event, a job or a broadcast to the framework.
     */
    private const array DISPATCH_FUNCTIONS = [
        'event',
        'dispatch',
        'dispatch_sync',
        'broadcast',
    ];

    /**
     * The calls that end a query and fetch rows.
     */
    public const array READ_TERMINALS = [
        'get',
        'first',
        'firstOrFail',
        'find',
        'findOrFail',
        'findMany',
        'exists',
        'doesntExist',
        'count',
        'sum',
        'max',
        'min',
        'avg',
        'pluck',
        'value',
        'sole',
        'lazy',
        'lazyById',
        'cursor',
        'chunk',
        'chunkById',
        'each',
        'paginate',
        'simplePaginate',
        'cursorPaginate',
        'firstWhere',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'method-effects-1-'.ModelFileList::digest();
    }

    /**
     * @param  ParsedFile  $file
     * @return list<MethodEffect>
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $effects = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $type) {
            $class = $type->namespacedName?->toString();

            if ($class === null || ! ParsedFile::isLoadable($class)) {
                continue;
            }

            foreach ($type->getMethods() as $method) {
                array_push($effects, ...self::effectsOf($class, $method));
            }
        }

        return $effects;
    }

    /**
     * @param  string  $class
     * @param  Stmt\ClassMethod  $method
     * @return list<MethodEffect>
     */
    private static function effectsOf(string $class, Stmt\ClassMethod $method): array
    {
        $from = "{$class}::{$method->name->toString()}";
        $body = $method->stmts ?? [];
        $effects = [];

        if ($method->name->toString() !== '__construct') {
            foreach (NodeIndex::find($body, self::writesState(...)) as $write) {
                $effects[] = [
                    'kind' => 'state',
                    'from' => $from,
                    'what' => 'writes its own state',
                    'line' => $write->getStartLine(),
                ];
            }
        }

        foreach (NodeIndex::findInstanceOf($body, Expr\FuncCall::class) as $call) {
            $name = $call->name instanceof Node\Name ? $call->name->toLowerString() : '';

            if (in_array($name, self::DISPATCH_FUNCTIONS, true)) {
                $effects[] = [
                    'kind' => 'dispatch',
                    'from' => $from,
                    'what' => "{$name}()",
                    'line' => $call->getStartLine(),
                ];
            }
        }

        $types = new MethodTypeReader($class, $method);

        foreach (NodeIndex::findInstanceOf($body, Expr\MethodCall::class) as $call) {
            $relation = self::relationQueriedBy($call, $types);

            if ($relation !== null) {
                $effects[] = [
                    'kind' => 'read',
                    'from' => $from,
                    'what' => $relation,
                    'line' => $call->getStartLine(),
                ];
            }
        }

        return $effects;
    }

    /**
     * Whether the node writes a property of the object or a static property: an assignment, a compound assignment,
     * an increment or an unset.
     */
    private static function writesState(Node $node): bool
    {
        $target = match (true) {
            $node instanceof Expr\Assign, $node instanceof Expr\AssignOp, $node instanceof Expr\AssignRef => $node->var,
            $node instanceof Expr\PreInc, $node instanceof Expr\PostInc,
            $node instanceof Expr\PreDec, $node instanceof Expr\PostDec => $node->var,
            default => null,
        };

        if ($node instanceof Stmt\Unset_) {
            return array_any($node->vars, self::isObjectProperty(...));
        }

        return $target !== null && self::isObjectProperty($target);
    }

    /**
     * Whether the expression is a property of $this or a static property, or an element inside one.
     */
    private static function isObjectProperty(Expr $target): bool
    {
        while ($target instanceof Expr\ArrayDimFetch) {
            $target = $target->var;
        }

        $isSelfProperty = $target instanceof Expr\PropertyFetch && $target->var instanceof Expr\Variable
            && $target->var->name === 'this';

        return $isSelfProperty || $target instanceof Expr\StaticPropertyFetch;
    }

    /**
     * The model and relation a call chain queries, as "Model::relation()->terminal()", when the call ends a query that
     * starts at a relation method of a model; none for any other call.
     */
    private static function relationQueriedBy(Expr\MethodCall $call, MethodTypeReader $types): string|null
    {
        $isTerminal = $call->name instanceof Node\Identifier
            && in_array($call->name->toString(), self::READ_TERMINALS, true);

        if (! $isTerminal) {
            return null;
        }

        $start = $call->var;

        while ($start instanceof Expr\MethodCall && ! self::isRelationCall($start, $types)) {
            $start = $start->var;
        }

        if (! $start instanceof Expr\MethodCall || ! $start->name instanceof Node\Identifier) {
            return null;
        }

        $model = $types->typeOf($start->var);

        return "{$model}::{$start->name->toString()}()->{$call->name->toString()}()";
    }

    /**
     * @param  Expr\MethodCall  $call
     * @param  MethodTypeReader  $types
     * @return bool
     */
    private static function isRelationCall(Expr\MethodCall $call, MethodTypeReader $types): bool
    {
        $model = $types->typeOf($call->var);

        if ($model === null || ! $call->name instanceof Node\Identifier || ! ParsedFile::isLoadable($model)) {
            return false;
        }

        if (! ParsedFile::extendsType($model, Model::class) || ! ParsedFile::reflectionOf($model)->hasMethod($call->name->toString())) {
            return false;
        }

        $returned = ParsedFile::reflectionOf($model)->method($call->name->toString())->returnType();
        $classNames = $returned->map(static fn (DeclaredType $type) => $type->classNames())->getOrElse([]);

        return array_any($classNames, static fn (string $class) => ParsedFile::matchesType($class, Relation::class));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [
                    new FixtureCase('each type of dependency is found and a validator a calculator and the outside are not (2)', ['tests/Fixtures/HandlerDependencies'], [
                        [
                            'kind' => 'state',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderCounter::countFired',
                            'what' => 'writes its own state',
                            'line' => 16,
                        ],
                        [
                            'kind' => 'read',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderHistory::lastSnoozeOf',
                            'what' => 'Tests\Fixtures\HandlerDependencies\Reminder::snoozes()->first()',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'dispatch',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderNotifier::notify',
                            'what' => 'event()',
                            'line' => 14,
                        ],
                    ]),
                    new FixtureCase('no class a handler uses reads writes dispatches or keeps state (2)', ['tests/Fixtures/HandlerDependencies'], [
                        [
                            'kind' => 'state',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderCounter::countFired',
                            'what' => 'writes its own state',
                            'line' => 16,
                        ],
                        [
                            'kind' => 'read',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderHistory::lastSnoozeOf',
                            'what' => 'Tests\Fixtures\HandlerDependencies\Reminder::snoozes()->first()',
                            'line' => 14,
                        ],
                        [
                            'kind' => 'dispatch',
                            'from' => 'Tests\Fixtures\HandlerDependencies\ReminderNotifier::notify',
                            'what' => 'event()',
                            'line' => 14,
                        ],
                    ]),
                ];
            }
        };
    }
}
