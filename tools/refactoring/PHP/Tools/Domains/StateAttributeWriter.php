<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Moves every state from #[RootState(<actor type>)] with #[StateType('<name>')] onto the one attribute,
 * #[State(<actor type>, '<name>', isRoot: true)], and a state with only #[StateType('<name>')] onto
 * #[State(Actor::class, '<name>')].
 */
final class StateAttributeWriter extends RefactorTool
{
    /**
     * The old root.
     */
    private const string OLD_ROOT = 'App\Engine\States\Attributes\RootState';

    /**
     * The old type.
     */
    private const string OLD_TYPE = 'App\Engine\States\Attributes\StateType';

    /**
     * The new state.
     */
    private const string NEW_STATE = 'App\Engine\States\Attributes\State';

    /**
     * The any actor.
     */
    private const string ANY_ACTOR = 'App\Engine\Actors\Contracts\Actor';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->rewriteStates(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * Rewrites the attributes of every state class that carries the old ones.
     */
    private function rewriteStates(CodebaseTree $tree): void
    {
        foreach ($tree->files('StateType') as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $this->rewriteClass($file, $class);
            }
        }
    }

    /**
     * Replaces the old attributes of one class with the one attribute.
     */
    private function rewriteClass(TreeFile $file, Class_ $class): void
    {
        $type = $this->attributeOf($class, self::OLD_TYPE);

        if ($type === null) {
            return;
        }

        $root = $this->attributeOf($class, self::OLD_ROOT);
        $actor = $root?->args[0]->value ?? new ClassConstFetch(new Name('Actor'), 'class');

        $arguments = [
            new Arg($actor),
            new Arg($type->args[0]->value),
        ];

        if ($root !== null) {
            $arguments[] = new Arg(new ConstFetch(new Name('true')), name: new Identifier('isRoot'));
        }

        $kept = array_values(array_filter($class->attrGroups, fn (AttributeGroup $group): bool => ! $this->isOld($group)));

        $class->attrGroups = [
            new AttributeGroup([new Attribute(new Name('State'), $arguments)]),
            ...$kept,
        ];

        $file->import(self::NEW_STATE);

        if ($root === null) {
            $file->import(self::ANY_ACTOR);
        }

        $file->markChanged();
    }

    /**
     * The class's attribute of the class name; none when it has none.
     */
    private function attributeOf(Class_ $class, string $name): Attribute|null
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (CodebaseTree::resolvedNameOf($attribute->name) === $name) {
                    return $attribute;
                }
            }
        }

        return null;
    }

    /**
     * Whether an attribute group holds one of the old attributes.
     */
    private function isOld(AttributeGroup $group): bool
    {
        foreach ($group->attrs as $attribute) {
            $name = CodebaseTree::resolvedNameOf($attribute->name);

            if ($name === self::OLD_ROOT || $name === self::OLD_TYPE) {
                return true;
            }
        }

        return false;
    }

    // ----------[ Tests ]----------

    /**
     * A root state and a state that is not a root move onto the one attribute.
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
                        'A root state and a state that is not a root move onto the one State attribute.',
                        new StateAttributeWriter(),
                        [
                            'tests/Fixtures/RefactorTools/StateAttributes/ShelfRootState.php',
                            'tests/Fixtures/RefactorTools/StateAttributes/ShelfNoteState.php',
                        ],
                    ),
                ];
            }
        };
    }
}
