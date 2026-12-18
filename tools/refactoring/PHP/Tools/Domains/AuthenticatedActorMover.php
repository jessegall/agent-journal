<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\TraitUse;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\ConstructorParameterRemover;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RelationApiWriter;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Takes the authenticated actor out of each command's constructor, with its argument wherever the command is built, and
 * gives the command the trait the bus fills instead. Takes no arguments.
 */
final class AuthenticatedActorMover extends RefactorTool
{
    /**
     * The attribute.
     */
    private const string ATTRIBUTE = 'AuthenticatedActor';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->moveActorsToTheTrait(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function moveActorsToTheTrait(CodebaseTree $tree): void
    {
        foreach (self::actorParametersIn($tree) as $command => $parameter) {
            foreach (ConstructorParameterRemover::remove($tree, $command, $parameter) as [$file, $class]) {
                self::useTrait($file, $class);
            }
        }
    }

    /**
     * The name of the constructor parameter that holds the authenticated actor, by the command that takes it.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, string>
     */
    private static function actorParametersIn(CodebaseTree $tree): array
    {
        $names = [];

        foreach ($tree->files([self::ATTRIBUTE]) as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach ($class->getMethod('__construct')->params ?? [] as $parameter) {
                    if (self::isMarked($parameter)) {
                        $names[(string) $class->name] = RelationApiWriter::parameterName($parameter);
                    }
                }
            }
        }

        return $names;
    }

    /**
     * Makes the class an authenticated command that uses the trait, as its first member.
     */
    private static function useTrait(TreeFile $file, Class_ $class): void
    {
        $implemented = array_map(static fn (Name $interface): string => $interface->getLast(), $class->implements);

        if (! in_array('AuthenticatedCommand', $implemented, true)) {
            $class->implements[] = new Name('AuthenticatedCommand');

            $file->import(AuthenticatedCommand::class);
        }

        array_unshift($class->stmts, new TraitUse([new Name('HasAuthenticatedActor')]));

        $file->import(HasAuthenticatedActor::class);

        $file->markChanged();
    }

    /**
     * Whether the parameter holds the authenticated actor.
     */
    private static function isMarked(Param $parameter): bool
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === self::ATTRIBUTE) {
                    return true;
                }
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A command that takes its actor loses it from its constructor and its callers, and gets the trait.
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
                        'The bus gives a command its actor, so no caller passes it.',
                        new AuthenticatedActorMover(),
                        [
                            'tests/Fixtures/RefactorTools/AuthenticatedActors/Shelves.php',
                        ],
                    ),
                ];
            }
        };
    }
}
