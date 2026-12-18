<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Engine\Reflection\Reflector;
use Override;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\EagerSharedRead;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines where code reads a page past what Inertia delivers: a loader header dispatched on, a refusal code kept or
 * shared by hand under its key or an alias of it, and a query or resolver read at once in a constructor or share.
 *
 * @extends CodeValidator<int>
 */
final readonly class PageReadScan extends CodeValidator
{
    /**
     * The flash key a refusal's code was sent under.
     */
    private const string REFUSAL_FLASH_KEY = 'refusal_code';

    /**
     * The refusal methods.
     */
    private const array REFUSAL_METHODS = [
        'get',
        'put',
        'with',
        'remember',
        'pull',
        'share',
    ];

    /**
     * The refusal statics.
     */
    private const array REFUSAL_STATICS = [
        'get',
        'put',
        'remember',
        'pull',
        'share',
    ];

    /**
     * The alias depth.
     */
    private const int ALIAS_DEPTH = 5;

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'page-read-refusal-header-eager-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $calls = NodeIndex::findInstanceOf($file->statements, MethodCall::class);
        $statics = NodeIndex::findInstanceOf($file->statements, StaticCall::class);

        $lines = [
            ...array_map(
                fn (MethodCall $call) => $call->getStartLine(),
                array_filter($calls, self::isHeaderOrRefusalRead(...)),
            ),
            ...array_map(
                fn (StaticCall $call) => $call->getStartLine(),
                array_filter($statics, self::isStaticRefusalRead(...)),
            ),
            ...self::sharedRefusalLines($file->statements),
            ...EagerSharedRead::linesIn($file->statements),
        ];

        $lines = array_values(array_unique($lines));

        sort($lines);

        return $lines;
    }

    /**
     * @param  MethodCall  $call
     * @return bool
     */
    private static function isHeaderOrRefusalRead(MethodCall $call): bool
    {
        if (! $call->name instanceof Identifier || $call->isPartialFunctionApplication()) {
            return false;
        }

        $key = $call->getArgs()[0]->value ?? null;

        if ($call->name->toString() === 'header' && $key instanceof String_) {
            return strcasecmp($key->value, 'X-Journal-Loader') === 0;
        }

        return in_array($call->name->toString(), self::REFUSAL_METHODS, true) && self::isRefusalKey($key, 0);
    }

    /**
     * A facade call keeping or sharing the code; Inertia's own flash is the native way and passes.
     */
    private static function isStaticRefusalRead(StaticCall $call): bool
    {
        if (! $call->class instanceof Name || ! $call->name instanceof Identifier || $call->isPartialFunctionApplication()) {
            return false;
        }

        $method = $call->name->toString();
        $isInertia = $call->class->getLast() === 'Inertia';
        $isKept = $isInertia ? $method === 'share' : in_array($method, self::REFUSAL_STATICS, true);

        return $isKept && self::isRefusalKey($call->getArgs()[0]->value ?? null, 0);
    }

    /**
     * An entry of a shared props array that sits under the refusal key.
     *
     * @param  array<Node>  $statements
     * @return list<int>
     */
    private static function sharedRefusalLines(array $statements): array
    {
        $lines = [];

        foreach (EagerSharedRead::scopesIn($statements) as $scope) {
            foreach (NodeIndex::findInstanceOf($scope, ArrayItem::class) as $item) {
                if ($item->key instanceof Node && self::isRefusalKey($item->key, 0)) {
                    $lines[] = $item->getStartLine();
                }
            }
        }

        return $lines;
    }

    /**
     * @param  Node|null  $key
     * @param  int  $depth
     * @return bool
     */
    private static function isRefusalKey(Node|null $key, int $depth): bool
    {
        if ($depth > self::ALIAS_DEPTH) {
            return false;
        }

        return match (true) {
            $key instanceof String_ => $key->value === self::REFUSAL_FLASH_KEY,
            $key instanceof ClassConstFetch => self::isRefusalConstant($key, $depth),
            $key instanceof Variable => self::isRefusalVariable($key, $depth),
            default => false,
        };
    }

    /**
     * @param  ClassConstFetch  $fetch
     * @param  int  $depth
     * @return bool
     */
    private static function isRefusalConstant(ClassConstFetch $fetch, int $depth): bool
    {
        if (! $fetch->class instanceof Name || ! $fetch->name instanceof Identifier) {
            return false;
        }

        $name = $fetch->name->toString();

        if (! in_array($fetch->class->toString(), ['self', 'static'], true)) {
            return false;
        }

        $class = self::enclosing($fetch, Class_::class);

        return $class instanceof Class_ && self::isRefusalKeyConstant($class, $name, $depth);
    }

    /**
     * @param  Class_  $class
     * @param  string  $name
     * @param  int  $depth
     * @return bool
     */
    private static function isRefusalKeyConstant(Class_ $class, string $name, int $depth): bool
    {
        foreach ($class->getConstants() as $declaration) {
            foreach ($declaration->consts as $constant) {
                if ($constant->name->toString() === $name && self::isRefusalKey($constant->value, $depth + 1)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  Variable  $variable
     * @param  int  $depth
     * @return bool
     */
    private static function isRefusalVariable(Variable $variable, int $depth): bool
    {
        $function = self::enclosing($variable, ClassMethod::class)
            ?? self::enclosing($variable, Function_::class)
            ?? self::enclosing($variable, Closure::class)
            ?? self::enclosing($variable, ArrowFunction::class);

        if (! is_string($variable->name) || ! $function instanceof Node) {
            return false;
        }

        $assignments = NodeIndex::findInstanceOf($function, Assign::class);

        return array_any(
            $assignments,
            fn (Assign $assign) => $assign->var instanceof Variable
                && $assign->var->name === $variable->name
                && self::isRefusalKey($assign->expr, $depth + 1),
        );
    }

    /**
     * The closest ancestor of the node that is of the type.
     *
     * @template TNode of Node
     *
     * @param  Node  $node
     * @param  class-string<TNode>  $type
     * @return TNode|null
     */
    private static function enclosing(Node $node, string $type): Node|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! Reflector::of($type)->isInstance($parent)) {
            $parent = $parent->getAttribute('parent');
        }

        return Reflector::of($type)->asInstance($parent)->getOrElse(null);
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
                    new FixtureCase('session refusals and loader header dispatch are found at their call sites', ['tests/Fixtures/NativeDelivery/Refusal'], [
                        13,
                        16,
                        21,
                        27,
                        34,
                    ]),
                ];
            }
        };
    }
}
