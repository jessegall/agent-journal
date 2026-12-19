<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Modifiers;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\Stmt\TraitUseAdaptation\Alias;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Steps\RenameMembersStep;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what LinkAssignmentValidator finds: a model method that only links a record and raises its event becomes the
 * model's own assign<Link>, which calls the one of its trait, taken in as __assign<Link>. Run as
 * php tools/refactor link-assignments [--apply].
 */
final class LinkAssignmentWriter extends RefactorTool
{
    /**
     * The start of a setter that links and saves.
     */
    private const string SAVING_SETTER = 'assign';

    /**
     * The start of the name under which a class calls the trait's version of a method it overrides.
     */
    public const string TRAIT_VERSION = '__';

    /**
     * The links each method sets, by the method's name: each method of the class that checks, sets the link of one of its
     * relations, saves the record and raises an event, and does nothing else.
     *
     * @param  Class_  $class
     * @return array<string, string>
     */
    public static function linksSetBy(Class_ $class): array
    {
        $links = [];

        foreach ($class->getMethods() as $method) {
            $link = $method->isPublic() ? self::linkSetBy($method) : null;

            if ($link !== null && $class->getMethod(lcfirst($link)) !== null) {
                $links[$method->name->toString()] = $link;
            }
        }

        return $links;
    }

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->renameMethods(...), $this->callTraitVersions(...)];
    }

    /**
     * Gives each such method the name of its link's setter, with every call of it.
     */
    private function renameMethods(CodebaseTree $tree): void
    {
        $renames = [];

        foreach (self::modelsIn($tree) as [, $class]) {
            $model = (string) $class->namespacedName;

            foreach (self::linksSetBy($class) as $method => $link) {
                $setter = self::SAVING_SETTER.$link;

                if ($method !== $setter) {
                    $renames[] = ['method', $model, $method, $setter];
                }
            }
        }

        if ($renames !== []) {
            new RenameMembersStep($renames, [], dirname(__DIR__, 5))($tree);
        }
    }

    /**
     * Writes the call of the trait's setter in place of the link and the save, and takes that setter in under its alias.
     */
    private function callTraitVersions(CodebaseTree $tree): void
    {
        foreach (self::modelsIn($tree) as [$file, $class]) {
            foreach (self::linksSetBy($class) as $name => $link) {
                $use = self::traitUseOf($tree, $class, $name);
                $method = $class->getMethod($name);

                if ($use === null || $method === null) {
                    fwrite(STDERR, "by hand: {$file->path}: no trait of the model has {$name}\n");

                    continue;
                }

                $alias = self::TRAIT_VERSION.$name;

                $use->adaptations[] = new Alias(null, $name, Modifiers::PRIVATE, $alias);

                $method->stmts = self::statementsCalling($alias, $method);

                $file->markChanged();
            }
        }
    }

    /**
     * Every class with a method that only links a record, with its file.
     *
     * @param  CodebaseTree  $tree
     * @return list<array{TreeFile, Class_}>
     */
    private static function modelsIn(CodebaseTree $tree): array
    {
        $models = [];

        foreach ($tree->files('->raise(') as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                if (self::linksSetBy($class) !== []) {
                    $models[] = [$file, $class];
                }
            }
        }

        return $models;
    }

    /**
     * The use statement of the class that brings the method along; none when no trait of it has the method.
     */
    private static function traitUseOf(CodebaseTree $tree, Class_ $class, string $method): TraitUse|null
    {
        foreach ($class->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                if ($tree->methodOf(CodebaseTree::resolvedNameOf($trait), $method) !== null) {
                    return $use;
                }
            }
        }

        return null;
    }

    /**
     * The method's statements with the link and the save as one call of the alias.
     *
     * @param  string  $alias
     * @param  ClassMethod  $method
     * @return list<Stmt>
     */
    private static function statementsCalling(string $alias, ClassMethod $method): array
    {
        $statements = [];

        foreach ($method->stmts ?? [] as $statement) {
            $call = self::selfCallIn($statement);
            $isLink = $call !== null && self::isNamed($call, '/^set[A-Z]/');
            $isSave = $call !== null && self::isNamed($call, '/^save$/');

            if ($isLink) {
                $statements[] = new Expression(new MethodCall($call->var, $alias, $call->args));
            } elseif (! $isSave) {
                $statements[] = $statement;
            }
        }

        return $statements;
    }

    /**
     * The link the method sets when it does nothing more than check, set it, save and raise an event.
     */
    private static function linkSetBy(ClassMethod $method): string|null
    {
        $names = [];

        foreach ($method->stmts ?? [] as $statement) {
            $name = self::selfCallIn($statement)?->name;

            if (! $name instanceof Identifier) {
                return null;
            }

            $names[] = $name->toString();
        }

        $steps = (array) preg_grep('/^assert/', $names, PREG_GREP_INVERT);

        if (preg_match('/^set([A-Z]\w*) save raise$/', implode(' ', $steps), $link) !== 1) {
            return null;
        }

        return $link[1];
    }

    /**
     * The call of a method of the object itself the statement is; none for any other statement.
     */
    private static function selfCallIn(Stmt $statement): MethodCall|null
    {
        $call = $statement instanceof Expression ? $statement->expr : null;
        $isSelfCall = $call instanceof MethodCall && $call->var instanceof Variable && $call->var->name === 'this';

        if (! $isSelfCall) {
            return null;
        }

        return $call;
    }

    /**
     * Whether the call reaches a method whose name fits the pattern.
     */
    private static function isNamed(MethodCall $call, string $pattern): bool
    {
        return $call->name instanceof Identifier && preg_match($pattern, $call->name->toString()) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a model that links its room under a name of its own.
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
                        'a method that only links a record takes the name of the setter and calls the one of the trait',
                        new LinkAssignmentWriter(),
                        [
                            'tests/Fixtures/RefactorTools/LinkAssignments/Lamp.php',
                            'tests/Fixtures/RefactorTools/LinkAssignments/LampRoomApi.php',
                        ],
                    ),
                ];
            }
        };
    }
}
