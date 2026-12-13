<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\CodeStyle;

use Override;
use PhpParser\Node\Expr\MethodCall;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\CodeStyle\FindAttributeValidator;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what FindAttributeValidator finds: attributes(X)->first() becomes findAttribute(X). Takes no arguments.
 */
final class FindAttribute extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->findAttribute(...),
        ];
    }

    /**
     * Rewrites each attributes(X)->first() to findAttribute(X) on the same object.
     */
    private function findAttribute(CodebaseTree $tree): void
    {
        foreach ($tree->files(['attributes(']) as $file) {
            foreach ($file->find(FindAttributeValidator::isFirstAttribute(...)) as $call) {
                $attributes = $call instanceof MethodCall ? $call->var : null;

                if ($attributes instanceof MethodCall) {
                    $file->replace($call, new MethodCall($attributes->var, 'findAttribute', $attributes->args));
                }
            }
        }
    }

    // ----------[ Tests ]----------

    /**
     * attributes(X)->first() becomes findAttribute(X), and nothing else changes.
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
                        'One attribute is read with findAttribute.',
                        new FindAttribute(),
                        [
                            'tests/Fixtures/RefactorTools/FindAttribute/TargetReader.php',
                        ],
                    ),
                ];
            }
        };
    }
}
