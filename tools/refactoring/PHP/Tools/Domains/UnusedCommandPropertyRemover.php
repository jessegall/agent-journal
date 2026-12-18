<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Domains\UnusedCommandPropertyValidator;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ConstructorParameterRemover;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what UnusedCommandPropertyValidator finds: removes a command property its handler does not use, with its
 * argument wherever the command is built (and the actor interface with its actor, and a constructor left empty), and makes a command whose handler uses its actor implement
 * AuthenticatedCommand. Takes no arguments.
 */
final class UnusedCommandPropertyRemover extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * The actor interface.
     */
    private const string ACTOR_INTERFACE = 'App\Engine\Bus\Contracts\AuthenticatedCommand';

    /**
     * {@inheritDoc}
     */
    #[Override]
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
                $this->addInterface($tree, Str::remove(UnusedCommandPropertyValidator::MISSING_INTERFACE, $finding));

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
     * Removes the property from the command's constructor, and its argument from every new of the command; the actor
     * goes with its trait and its interface.
     */
    private function removeProperty(CodebaseTree $tree, string $command, string $property): void
    {
        if ($property !== UnusedCommandPropertyValidator::ACTOR_PROPERTY) {
            ConstructorParameterRemover::remove($tree, $command, $property);

            return;
        }

        foreach ($tree->files([$command]) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                if ($class->name?->toString() === $command) {
                    $class->implements = array_values(array_filter($class->implements, self::isForeignInterface(...)));
                    $class->stmts = array_values(array_filter($class->stmts, self::isNoActorTrait(...)));

                    $file->markChanged();
                }
            }
        }
    }

    /**
     * Whether the class member is anything but the use of the actor's trait.
     */
    private static function isNoActorTrait(Stmt $member): bool
    {
        $traits = $member instanceof TraitUse ? $member->traits : [];

        return ! array_any($traits, static fn (Name $trait): bool => $trait->getLast() === UnusedCommandPropertyValidator::ACTOR_TRAIT);
    }

    /**
     * Whether the interface name is not the actor interface.
     */
    private static function isForeignInterface(Name $interface): bool
    {
        return $interface->getLast() !== UnusedCommandPropertyValidator::ACTOR_INTERFACE;
    }

    // ----------[ Tests ]----------

    /**
     * An unused property goes with its arguments, and a command whose handler uses its actor gets the interface.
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
                        'A command keeps only what its handler uses.',
                        new UnusedCommandPropertyRemover(),
                        [
                            'tests/Fixtures/RefactorTools/UnusedCommandProperties/Shelves.php',
                        ],
                    ),
                ];
            }
        };
    }
}
