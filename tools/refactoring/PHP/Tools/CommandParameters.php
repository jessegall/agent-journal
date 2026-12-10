<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Node;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\CommandParameterOrder;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what CommandParameterOrderTest finds: orders each command's promoted parameters, and names the positional
 * arguments of every call that would otherwise change their binding.
 */
final class CommandParameters extends RefactorTool
{
    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->orderCommands(...),
        ];
    }

    private function orderCommands(CodebaseTree $tree): void
    {
        $orders = $this->orderConstructors($tree);

        if ($orders === []) {
            return;
        }

        foreach ($tree->files('new ') as $file) {
            foreach ($file->nodesOf(New_::class) as $call) {
                $this->nameArguments($file, $call, $orders);
            }
        }
    }

    /**
     * Orders the constructor of each command and gives back its parameters as they were, by lowercase class name.
     *
     * @return array<string, list<Param>>
     */
    private function orderConstructors(CodebaseTree $tree): array
    {
        $orders = [];

        foreach ($tree->files('__construct') as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $constructor = $class->getMethod('__construct');

                if ($constructor === null || $class->namespacedName === null || ! CommandParameterOrder::isCommand($class)) {
                    continue;
                }

                $parameters = array_values($constructor->params);
                $ordered = CommandParameterOrder::ordered($parameters);

                if ($ordered === $parameters) {
                    continue;
                }

                $orders[strtolower($class->namespacedName->toString())] = $parameters;
                $constructor->params = $ordered;
                $file->markChanged();
            }
        }

        return $orders;
    }

    /**
     * Names each positional argument from the first one whose place changed.
     *
     * @param  array<string, list<Param>>  $orders
     */
    private function nameArguments(TreeFile $file, New_ $call, array $orders): void
    {
        $target = self::targetOf($call);

        if ($target === null || ! isset($orders[$target])) {
            return;
        }

        $parameters = $orders[$target];
        $ordered = CommandParameterOrder::ordered($parameters);
        $needsNames = false;

        foreach ($call->getArgs() as $index => $argument) {
            if ($argument->unpack) {
                fwrite(STDERR, "{$file->path}:{$call->getStartLine()} unpacks arguments for {$target}\n");

                return;
            }

            if ($argument->name !== null) {
                continue;
            }

            $parameter = $parameters[$index] ?? null;

            if ($parameter === null) {
                continue;
            }

            $needsNames = $needsNames || $ordered[$index] !== $parameter;

            if ($needsNames && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $argument->name = new Identifier($parameter->var->name);
                $file->markChanged();
            }
        }
    }

    private static function targetOf(New_ $call): string|null
    {
        if (! $call->class instanceof Name) {
            return null;
        }

        if (! $call->class->isSpecialClassName()) {
            return strtolower(CodebaseTree::resolvedNameOf($call->class));
        }

        $class = self::enclosingClass($call);
        $name = $call->class->toLowerString() === 'parent' ? $class?->extends : $class?->namespacedName;

        if ($name === null) {
            return null;
        }

        return strtolower(CodebaseTree::resolvedNameOf($name));
    }

    private static function enclosingClass(Node $node): Class_|null
    {
        $parent = $node->getAttribute('parent');

        while ($parent instanceof Node && ! $parent instanceof Class_) {
            $parent = $parent->getAttribute('parent');
        }

        if ($parent instanceof Class_) {
            return $parent;
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * The command-parameters tool on one shared tree: a command's promoted parameters are grouped, and a call that passed
     * them by position names them where their place moved; nothing is written.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A command gets its promoted parameters grouped, and its calls name the arguments whose place moved',
                        new CommandParameters(),
                        [
                            'tests/Deprecated/Fixtures/CommandParameterOrder/StartRunCommand.php',
                            'tests/Deprecated/Fixtures/CommandParameterOrder/StartRunCalls.php',
                        ],
                    ),
                ];
            }
        };
    }
}
