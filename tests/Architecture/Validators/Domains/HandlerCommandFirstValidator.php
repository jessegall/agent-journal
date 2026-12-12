<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\HandlerCommandFirst;

/**
 * A command handler whose handle() takes the command it handles anywhere but first. Each fault is
 * "line<TAB>Handler::handle".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class HandlerCommandFirstValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'handler-command-first:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::find($file->statements, self::isLateCommandHandler(...)) as $class) {
            if ($class instanceof Class_) {
                $faults[] = "{$class->getMethod('handle')?->getStartLine()}\t{$class->name}::handle";
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Take the handled command first in handle(). Fix them all with php tools/refactor handler-command-first '
            .'--apply';
    }

    public function fixingTool(): RefactorTool
    {
        return new HandlerCommandFirst();
    }

    /**
     * Whether the node is a command handler whose handle() takes its command after another parameter.
     *
     * @return bool
     */
    public static function isLateCommandHandler(Node $node): bool
    {
        if (! $node instanceof Class_) {
            return false;
        }

        $handle = $node->getMethod('handle');
        $position = $handle === null ? null : self::commandPositionIn($node, $handle);

        return $position !== null && $position > 0;
    }

    /**
     * The place of the handled command among handle()'s parameters; none when it does not take it or names no command.
     */
    public static function commandPositionIn(Class_ $class, ClassMethod $handle): int|null
    {
        $command = self::handledCommandOf($class);

        foreach ($handle->params as $position => $parameter) {
            $isCommand = $command !== null
                && $parameter->type instanceof Name
                && $parameter->type->getLast() === $command;

            if ($isCommand) {
                return $position;
            }
        }

        return null;
    }

    /**
     * The short name of the command the #[Handles] attribute names; none for a class without it.
     */
    private static function handledCommandOf(Class_ $class): string|null
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $argument = $attribute->args[0]->value ?? null;
                $isHandles = $attribute->name->getLast() === 'Handles'
                    && $argument instanceof ClassConstFetch
                    && $argument->class instanceof Name;

                if ($isHandles) {
                    return $argument->class->getLast();
                }
            }
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * A handler that takes its command after another parameter is found.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a command taken after a target is found; a command taken first, or not at all, is not',
                        ['tests/Fixtures/HandlerCommandFirst'],
                        ["13\tStockShelfHandler::handle"],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
