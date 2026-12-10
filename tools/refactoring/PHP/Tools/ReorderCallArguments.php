<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;

/**
 * Puts the arguments of each call of a method, by name, in another order, a nested call or a closure moving whole, and
 * may give the call a new name in the same run. Given as `method=<name> order=<positions> [to=<new name>]`, such as
 * `method=runAsJournal order=1,0 to=asSystem`.
 */
final class ReorderCallArguments extends RefactorTool implements TakesArguments
{
    // ----------[ Steps ]----------

    /**
     * @param  list<int>  $order  the old position of the argument that takes each new position
     */
    public function __construct(
        private readonly string $method,
        private readonly array $order,
        private readonly string $newName,
    ) {}

    public static function fromArguments(array $arguments): static
    {
        $options = [];

        foreach ($arguments as $argument) {
            [$key, $value] = explode('=', $argument, 2) + [1 => ''];
            $options[$key] = $value;
        }

        $method = $options['method'] ?? '';
        $order = array_map(intval(...), array_filter(explode(',', $options['order'] ?? ''), static fn (string $position) => $position !== ''));

        return new self($method, array_values($order), $options['to'] ?? $method);
    }

    protected function steps(): array
    {
        return [$this->reorder(...)];
    }

    private function reorder(CodebaseTree $tree): void
    {
        $isCall = fn (MethodCall $call): bool => $this->isCallOfMethod($call);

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
        $isNamed = $call->name instanceof Identifier && $call->name->toString() === $this->method;

        return $isNamed && ! $call->isFirstClassCallable() && count($call->getArgs()) === count($this->order);
    }
}
