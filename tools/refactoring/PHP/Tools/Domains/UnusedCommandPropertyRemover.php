<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use PhpParser\Comment\Doc;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Domains\UnusedCommandPropertyValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what UnusedCommandPropertyValidator finds: removes a command property its handler does not use, with its
 * argument wherever the command is built (and the actor interface with its actor, and a constructor left empty), and makes a command whose handler uses its actor implement
 * AuthenticatedCommand. Takes no arguments.
 */
final class UnusedCommandPropertyRemover extends RefactorTool
{
    // ----------[ Steps ]----------

    private const string ACTOR_INTERFACE = 'App\Engine\Bus\Contracts\AuthenticatedCommand';

    protected function steps(): array
    {
        return [
            $this->keepUsedProperties(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Applies every finding the facts of the whole tree give.
     */
    private function keepUsedProperties(CodebaseTree $tree): void
    {
        $facts = [];

        foreach ($tree->files(['Command']) as $file) {
            array_push($facts, ...UnusedCommandPropertyValidator::factsOf($file->statements));
        }

        foreach (UnusedCommandPropertyValidator::findingsOf($facts) as $finding) {
            if (str_ends_with($finding, UnusedCommandPropertyValidator::MISSING_INTERFACE)) {
                $this->addInterface($tree, str_replace(UnusedCommandPropertyValidator::MISSING_INTERFACE, '', $finding));

                continue;
            }

            [$command, $property] = explode('::$', $finding);
            $this->removeProperty($tree, $command, $property);
        }
    }

    /**
     * Makes the command implement the actor interface.
     */
    private function addInterface(CodebaseTree $tree, string $command): void
    {
        foreach ($tree->files([$command]) as $file) {
            foreach ($file->find(static fn ($node): bool => $node instanceof Class_ && $node->name?->toString() === $command) as $class) {
                if ($class instanceof Class_) {
                    $class->implements[] = new Name('AuthenticatedCommand');
                    $file->import(self::ACTOR_INTERFACE);
                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Removes the property from the command's constructor, and its argument from every new of the command.
     */
    private function removeProperty(CodebaseTree $tree, string $command, string $property): void
    {
        $position = null;

        foreach ($tree->files([$command]) as $file) {
            foreach ($file->find(static fn ($node): bool => $node instanceof Class_ && $node->name?->toString() === $command) as $class) {
                $constructor = $class instanceof Class_ ? $class->getMethod('__construct') : null;

                foreach ($constructor?->params ?? [] as $index => $parameter) {
                    if ($parameter->var instanceof Variable && $parameter->var->name === $property) {
                        $position = $index;
                        array_splice($constructor->params, $index, 1);
                        self::dropParameterTag($constructor, $property);
                        self::dropActorInterface($class, $parameter);
                        self::dropEmptyConstructor($class);
                        $file->markChanged();
                    }
                }
            }
        }

        if ($position === null) {
            return;
        }

        foreach ($tree->files([$command]) as $file) {
            foreach ($file->find(static fn ($node): bool => $node instanceof New_ && $node->class instanceof Name && $node->class->getLast() === $command) as $new) {
                if ($new instanceof New_ && self::dropArgument($new, $position, $property)) {
                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Removes the actor interface from the command when its actor property goes.
     */
    private static function dropActorInterface(Class_ $class, Param $parameter): void
    {
        if (! self::isActor($parameter)) {
            return;
        }

        $class->implements = array_values(array_filter($class->implements, self::isForeignInterface(...)));
    }

    /**
     * Whether the parameter carries the authenticated actor attribute.
     */
    private static function isActor(Param $parameter): bool
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'AuthenticatedActor') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether the interface name is not the actor interface.
     */
    private static function isForeignInterface(Name $interface): bool
    {
        return $interface->getLast() !== UnusedCommandPropertyValidator::ACTOR_INTERFACE;
    }

    /**
     * Removes the command's constructor when it has no parameter left.
     */
    private static function dropEmptyConstructor(Class_ $class): void
    {
        $constructor = $class->getMethod('__construct');

        if ($constructor === null || $constructor->params !== []) {
            return;
        }

        $class->stmts = array_values(array_filter($class->stmts, static fn ($statement): bool => $statement !== $constructor));
    }

    /**
     * Removes the argument for the property: the named one, or the one at its place.
     */
    private static function dropArgument(New_ $new, int $position, string $property): bool
    {
        foreach ($new->args as $index => $argument) {
            if ($argument instanceof Arg && $argument->name?->toString() === $property) {
                array_splice($new->args, $index, 1);

                return true;
            }
        }

        $isPositional = isset($new->args[$position]) && $new->args[$position] instanceof Arg && $new->args[$position]->name === null;

        if ($isPositional) {
            array_splice($new->args, $position, 1);
        }

        return $isPositional;
    }

    /**
     * Removes the property's @param line from the constructor's doc comment, and the comment when nothing is left.
     */
    private static function dropParameterTag(object $constructor, string $property): void
    {
        $document = $constructor->getDocComment();

        if ($document === null) {
            return;
        }

        $lines = array_filter(explode("\n", $document->getText()), static fn (string $line): bool => ! str_contains($line, "\${$property} ") && ! str_ends_with(rtrim($line), "\${$property}"));
        $isEmpty = array_filter($lines, static fn (string $line): bool => preg_match('/^\s*\/?\*+\/?\s*$/', $line) !== 1) === [];
        $constructor->setDocComment(new Doc($isEmpty ? '' : implode("\n", $lines)));
    }

    // ----------[ Tests ]----------

    /**
     * An unused property goes with its arguments, and a command whose handler uses its actor gets the interface.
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
                        'A command keeps only what its handler uses.',
                        new UnusedCommandPropertyRemover(),
                        ['tests/Fixtures/RefactorTools/UnusedCommandProperties/Shelves.php'],
                    ),
                ];
            }
        };
    }
}
