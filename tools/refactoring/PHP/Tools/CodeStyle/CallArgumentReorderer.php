<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use App\Engine\Options\Option;
use InvalidArgumentException;
use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Puts the arguments of each call of a method, by name, in another order, a nested call or a closure moving whole, and
 * may give the call a new name in the same run. Given as `method=<name> order=<positions> [to=<new name>]`, such as
 * `method=runAsJournal order=1,0 to=asSystem`.
 */
final class CallArgumentReorderer extends RefactorTool implements ArgumentReceiver
{

    // ----------[ Steps ]----------

    /**
     * @param  string  $method
     * @param  list<int>  $order  the old position of the argument that takes each new position
     * @param  string  $newName
     */
    public function __construct(
        private readonly string $method,
        private readonly array $order,
        private readonly string $newName,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $options = [];

        foreach ($arguments as $argument) {
            $pair = explode('=', $argument, 2);

            if (count($pair) === 2) {
                $options[$pair[0]] = $pair[1];
            }
        }

        $method = $options['method'] ?? throw new InvalidArgumentException('Name the method with method=<name>.');
        $order = Option::fromArraysValue($options, 'order')->map(self::positionsIn(...))->getOrElse([]);

        return new self($method, $order, $options['to'] ?? $method);
    }

    /**
     * The positions a comma-separated order names, in its order.
     *
     * @param  string  $order
     * @return list<int>
     */
    private static function positionsIn(string $order): array
    {
        $positions = array_filter(explode(',', $order), static fn (string $position) => Option::fromValue($position)->isDefined());

        return array_values(array_map(intval(...), $positions));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->reorder(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function reorder(CodebaseTree $tree): void
    {
        $isCall = $this->isCallOfMethod(?);

        foreach ($tree->nodesOf(MethodCall::class, "{$this->method}(", $isCall) as [$file, $call]) {
            $arguments = $call->getArgs();
            $reordered = array_map(fn (int $position) => $arguments[$position], $this->order);

            $call->args = $reordered;
            $call->name = new Identifier($this->newName);

            $file->markChanged();
        }
    }

    /**
     * Whether the call is of the method, with exactly as many arguments as the order names.
     */
    private function isCallOfMethod(MethodCall $call): bool
    {
        return $this->isNamed($call) && ! $call->isPartialFunctionApplication() && count($call->getArgs()) === count($this->order);
    }

    /**
     * Whether it is named.
     */
    private function isNamed(MethodCall $call): bool
    {
        return $call->name instanceof Identifier && $call->name->toString() === $this->method;
    }

    // ----------[ Tests ]----------

    /**
     * A call with as many arguments as the order names is reordered and renamed; a call with another count stays.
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
                        'A call with as many arguments as the order names is reordered and renamed, another count stays.',
                        new CallArgumentReorderer('shine', [1, 0], 'glow'),
                        [
                            'tests/Fixtures/RefactorTools/ReorderCallArguments/Switchboard.php',
                        ],
                    ),
                ];
            }

            public function test_options_are_read_into_a_method_an_order_and_a_new_name(): void
            {
                $tool = CallArgumentReorderer::fromArguments(['method=runAsJournal', 'order=1,0', 'to=asSystem']);

                $this->assertEquals(new CallArgumentReorderer('runAsJournal', [1, 0], 'asSystem'), $tool);
            }

            public function test_the_new_name_defaults_to_the_method(): void
            {
                $tool = CallArgumentReorderer::fromArguments(['method=shine', 'order=1,0']);

                $this->assertEquals(new CallArgumentReorderer('shine', [1, 0], 'shine'), $tool);
            }
        };
    }
}
