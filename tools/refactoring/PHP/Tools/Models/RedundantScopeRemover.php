<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Models\RedundantScopeValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what RedundantScopeValidator finds: every call of a scope that only repeats a builder method calls that method
 * instead, a key match read with first() or firstOrFail() becomes find() or findOrFail(), and the scope goes. A scope
 * whose name another method also has is left as it is. Takes no arguments.
 */
final class RedundantScopeRemover extends RefactorTool
{
    /**
     * The reads of one record that a key match folds into, by the find method that does both.
     */
    private const array FIND_READS = [
        'first' => 'find',
        'firstOrFail' => 'findOrFail',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->replaceScopes(...),
        ];
    }

    /**
     * Points every call of a redundant scope at its builder method and removes the scope.
     */
    private function replaceScopes(CodebaseTree $tree): void
    {
        $scopes = $this->redundantScopesOf($tree);

        if ($scopes === []) {
            return;
        }

        $names = array_keys($scopes);

        foreach ($tree->files($names) as $file) {
            $innermostFirst = array_reverse($file->nodesOf(MethodCall::class));

            foreach ($innermostFirst as $call) {
                $this->replaceCall($file, $call, $scopes);
            }

            foreach ($file->nodesOf(StaticCall::class) as $call) {
                $this->renameStaticCall($file, $call, $scopes);
            }

            $this->removeScopes($file, $scopes);
        }
    }

    /**
     * Each redundant scope of the tree by its name, with the builder method it repeats; a name another method also
     * has is left out.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, string>
     */
    private function redundantScopesOf(CodebaseTree $tree): array
    {
        $scopes = [];
        $remainingNames = [];

        foreach ($tree->files('Scope') as $file) {
            foreach ($file->nodesOf(ClassMethod::class) as $method) {
                $builderMethod = RedundantScopeValidator::builderMethodRepeatedBy($method);
                $name = $method->name->toString();

                if ($builderMethod === null) {
                    $remainingNames[$name] = true;
                } else {
                    $scopes[$name] = $builderMethod;
                }
            }
        }

        return array_diff_key($scopes, $remainingNames);
    }

    /**
     * Calls the builder method in the scope call's place, folded into find() or findOrFail() when a read follows.
     *
     * @param  TreeFile  $file
     * @param  MethodCall  $call
     * @param  array<string, string>  $scopes
     */
    private function replaceCall(TreeFile $file, MethodCall $call, array $scopes): void
    {
        $name = $call->name instanceof Identifier ? $call->name->name : '';

        if (! isset($scopes[$name])) {
            return;
        }

        $builderMethod = $scopes[$name];
        $read = $call->getAttribute('parent');
        $readName = $read instanceof MethodCall && $read->name instanceof Identifier ? $read->name->name : '';
        $isFoldedRead = $builderMethod === 'whereKey' && isset(self::FIND_READS[$readName]) && $read->args === [];

        if ($isFoldedRead) {
            $find = new MethodCall($call->var, self::FIND_READS[$readName], $call->args);

            $file->replace($read, $find);

            return;
        }

        $arguments = $builderMethod === 'whereKey' ? $call->args : [];

        $file->replace($call, new MethodCall($call->var, $builderMethod, $arguments));
    }

    /**
     * Calls the builder method in a static scope call's place.
     *
     * @param  TreeFile  $file
     * @param  StaticCall  $call
     * @param  array<string, string>  $scopes
     */
    private function renameStaticCall(TreeFile $file, StaticCall $call, array $scopes): void
    {
        $name = $call->name instanceof Identifier ? $call->name->name : '';

        if (isset($scopes[$name])) {
            $call->name = new Identifier($scopes[$name]);

            $file->markChanged();
        }
    }

    /**
     * Takes the redundant scopes out of the file's classes.
     *
     * @param  TreeFile  $file
     * @param  array<string, string>  $scopes
     */
    private function removeScopes(TreeFile $file, array $scopes): void
    {
        foreach ($file->nodesOf(ClassLike::class) as $type) {
            $kept = [];

            foreach ($type->stmts as $statement) {
                $isRedundant = $statement instanceof ClassMethod
                    && isset($scopes[$statement->name->toString()])
                    && RedundantScopeValidator::builderMethodRepeatedBy($statement) !== null;

                $kept = $isRedundant ? $kept : [
                    ...$kept,
                    $statement,
                ];
            }

            if (count($kept) !== count($type->stmts)) {
                $type->stmts = $kept;

                $file->markChanged();
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * Each call of a redundant scope calls the builder method, a key read becomes find, and the scope goes.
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
                        'Scope calls become builder calls or find reads, and the redundant scopes go.',
                        new RedundantScopeRemover(),
                        [
                            'tests/Fixtures/RefactorTools/RedundantScopes/Book.php',
                            'tests/Fixtures/RefactorTools/RedundantScopes/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
