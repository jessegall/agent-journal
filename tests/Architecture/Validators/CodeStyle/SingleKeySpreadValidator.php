<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use Override;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A spread of a call to a method of the same class whose every return is an array of one and the same fixed key, declared
 * in the class or a class it extends: the caller names that key and the method returns only its value. Per file it
 * gives each class with the class it extends, its methods of one fixed key and its spreads of its own calls.
 *
 * @extends CodeValidator<array{string, array{parent: string|null, singleKeys: array<string, string>, spreads: list<array{string, int}>}}>
 */
final readonly class SingleKeySpreadValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'single-key-spreads:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            if ($class->namespacedName !== null) {
                $facts[] = [
                    $class->namespacedName->toString(),
                    self::spreadFactsOf($class),
                ];
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name the one key a spread call gives, and let the method return its value.';
    }

    /**
     * The returns of a method's own body, leaving out those of the closures and arrow functions written in it.
     *
     * @param  ClassMethod  $method
     * @return list<Return_>
     */
    private static function methodReturns(ClassMethod $method): array
    {
        $returns = [];
        $pending = $method->stmts ?? [];

        while ($pending !== []) {
            $node = array_shift($pending);

            if ($node instanceof Closure || $node instanceof ArrowFunction || $node instanceof ClassLike) {
                continue;
            }

            if ($node instanceof Return_) {
                $returns[] = $node;
            }

            foreach ($node->getSubNodeNames() as $name) {
                $child = $node->{$name};
                $children = is_array($child) ? $child : [$child];

                $pending = [
                    ...$pending,
                    ...array_filter($children, fn (mixed $one) => $one instanceof Node),
                ];
            }
        }

        return $returns;
    }

    /**
     * The one fixed key every return of the method hands back alone, as an array literal or as a local array the method
     * fills only under that key; none when a return gives anything else.
     */
    private static function singleKeyOf(ClassMethod $method): string|null
    {
        $keys = [];

        foreach (self::methodReturns($method) as $return) {
            $key = $return->expr instanceof Variable
                ? self::keyFilledInto($method, $return->expr)
                : self::keyOfLiteral($return->expr);

            if ($key === null) {
                return null;
            }

            $keys[$key] = true;
        }

        if (count($keys) !== 1) {
            return null;
        }

        return array_key_first($keys);
    }

    /**
     * The key of an array literal of one fixed key; none for any other value.
     */
    private static function keyOfLiteral(Node|null $value = null): string|null
    {
        if (! $value instanceof Array_ || count($value->items) !== 1) {
            return null;
        }

        $item = $value->items[0];

        if ($item->unpack || ! $item->key instanceof String_) {
            return null;
        }

        return $item->key->value;
    }

    /**
     * The one key a method fills its local array under: it starts empty and every other write sets that fixed key.
     */
    private static function keyFilledInto(ClassMethod $method, Variable $local): string|null
    {
        $keys = [];
        $assigns = NodeIndex::findInstanceOf($method->stmts ?? [], Assign::class);
        $writes = array_filter($assigns, fn (Assign $assign) => self::namesLocal($assign->var, $local));

        foreach ($writes as $write) {
            if ($write->var instanceof Variable) {
                if (! $write->expr instanceof Array_ || $write->expr->items !== []) {
                    return null;
                }

                continue;
            }

            if (! $write->var instanceof ArrayDimFetch || ! $write->var->dim instanceof String_) {
                return null;
            }

            $keys[$write->var->dim->value] = true;
        }

        if (count($keys) !== 1) {
            return null;
        }

        return array_key_first($keys);
    }

    /**
     * Whether an assignment writes the local itself or one key of it.
     */
    private static function namesLocal(Node $target, Variable $local): bool
    {
        if ($target instanceof ArrayDimFetch) {
            $target = $target->var;
        }

        return $target instanceof Variable && $target->name === $local->name;
    }

    /**
     * The name of the class's own method a spread calls: $this->name(...) or self::name(...) and static::name(...).
     */
    private static function calledMethodOnSelf(Node $value): string|null
    {
        if ($value instanceof MethodCall && $value->var instanceof Variable && $value->var->name === 'this') {
            if ($value->name instanceof Identifier) {
                return $value->name->toString();
            }

            return null;
        }

        if ($value instanceof StaticCall && $value->class instanceof Name && in_array($value->class->toLowerString(), [
            'self',
            'static',
        ], true)) {
            if ($value->name instanceof Identifier) {
                return $value->name->toString();
            }

            return null;
        }

        return null;
    }

    /**
     * What a class holds for the scan: the class it extends, its methods of one fixed key, and its spreads of its own calls.
     *
     * @param  ClassLike  $class
     * @return array{parent: string|null, singleKeys: array<string, string>, spreads: list<array{string, int}>}
     */
    private static function spreadFactsOf(ClassLike $class): array
    {
        $singleKeys = [];

        foreach ($class->getMethods() as $method) {
            $key = self::singleKeyOf($method);

            if ($key !== null) {
                $singleKeys[$method->name->toString()] = $key;
            }
        }

        $spreads = [];

        $items = NodeIndex::findInstanceOf($class->stmts, ArrayItem::class);

        foreach (array_filter($items, fn (ArrayItem $item) => $item->unpack) as $spread) {
            $called = self::calledMethodOnSelf($spread->value);

            if ($called !== null) {
                $spreads[] = [
                    $called,
                    $spread->getStartLine(),
                ];
            }
        }

        $parent = $class instanceof Class_ && $class->extends !== null ? $class->extends->toString() : null;

        return [
            'parent' => $parent,
            'singleKeys' => $singleKeys,
            'spreads' => $spreads,
        ];
    }

    /**
     * The fixed key of the method as the class or a class it extends declares it; none when neither gives one.
     *
     * @param  array<string, array{parent: string|null, singleKeys: array<string, string>}>  $classes
     * @param  string  $class
     * @param  string  $method
     * @return string|null
     */
    private static function inheritedSingleKey(array $classes, string $class, string $method): string|null
    {
        $seen = [];

        while (isset($classes[$class]) && ! isset($seen[$class])) {
            $seen[$class] = true;

            if (isset($classes[$class]['singleKeys'][$method])) {
                return $classes[$class]['singleKeys'][$method];
            }

            $class = $classes[$class]['parent'] ?? '';
        }

        return null;
    }

    /**
     * The spreads of a method that only gives one fixed key, as "file:line<TAB>fault", from each file's class facts.
     *
     * @param  array<string, list<array{string, array{parent: string|null, singleKeys: array<string, string>, spreads: list<array{string, int}>}}>>  $factsByFile
     * @return list<string>
     */
    public static function faultsOf(array $factsByFile): array
    {
        $classes = [];
        $files = [];

        foreach ($factsByFile as $file => $facts) {
            foreach ($facts as [$name, $classFacts]) {
                $classes[$name] = $classFacts;

                $files[$name] = $file;
            }
        }

        $faults = [];

        foreach ($classes as $name => $facts) {
            foreach ($facts['spreads'] as [$called, $line]) {
                $key = self::inheritedSingleKey($classes, $name, $called);

                if ($key !== null) {
                    $faults[] = "{$files[$name]}:{$line}\tspreads {$called}(), which only gives the key '{$key}'; name the key "
                        .'here and return its value';
                }
            }
        }

        return $faults;
    }

    // ----------[ Tests ]----------

    /**
     * A caller never spreads a method of its class that only ever gives one fixed key: it names the key and the method
     * returns the value. SingleKeySpreadValidator lists every such spread.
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
                    new FixtureCase('no caller spreads a method of one fixed key', ['tests/Fixtures/SingleKeySpreads/SpreadsOneKey.php'], [[
                        'Tests\Fixtures\SingleKeySpreads\SpreadsOneKey',
                        [
                            'parent' => null,
                            'singleKeys' => [
                                'title' => 'title',
                                'width' => 'width',
                            ],
                            'spreads' => [
                                [
                                    'title',
                                    15,
                                ],
                                [
                                    'width',
                                    16,
                                ],
                                [
                                    'size',
                                    17,
                                ],
                            ],
                        ],
                    ]]),
                    new FixtureCase('a literal and a filled one key array are listed and several keys are not', ['tests/Fixtures/SingleKeySpreads/SpreadsOneKey.php'], [[
                        'Tests\Fixtures\SingleKeySpreads\SpreadsOneKey',
                        [
                            'parent' => null,
                            'singleKeys' => [
                                'title' => 'title',
                                'width' => 'width',
                            ],
                            'spreads' => [
                                [
                                    'title',
                                    15,
                                ],
                                [
                                    'width',
                                    16,
                                ],
                                [
                                    'size',
                                    17,
                                ],
                            ],
                        ],
                    ]]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = 'Name the key at the caller and return only its value: ';

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/SingleKeySpreads/SpreadsOneKey.php';

            public function test_no_caller_spreads_a_method_of_one_fixed_key(): void
            {
                $output = $this->validateOutput('app', 'domain', 'tools');

                $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
            }

            public function test_a_literal_and_a_filled_one_key_array_are_listed_and_several_keys_are_not(): void
            {
                $output = $this->validateOutput(self::FIXTURE);

                $this->assertStringContainsString(self::FIXTURE.':15', $output);
                $this->assertStringContainsString(self::FIXTURE.':16', $output);
                $this->assertStringNotContainsString(self::FIXTURE.':17', $output);
            }

            /**
             * @param  string  ...$paths
             * @return string
             */
            private function validateOutput(string ...$paths): string
            {
                $facts = self::validatorFindings(SingleKeySpreadValidator::class, array_values($paths));

                return implode("\n", SingleKeySpreadValidator::faultsOf($facts));
            }
        };
    }
}
