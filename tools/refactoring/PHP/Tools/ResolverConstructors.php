<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\HandlerStepSpacing;
use Tests\Architecture\Support\ResolverConstructorFormat;
use Tests\Architecture\Support\ResolverRelationshipLayout;
use Tests\Architecture\Support\YieldedCommandLayout;
use Tests\Architecture\Support\YieldSpacing;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what ResolverConstructorTest finds: writes the constructors that inject model resolvers as the test asks, moves
 * a relationship read into Load, and lays out the yields and the steps of handlers.
 */
final class ResolverConstructors extends RefactorTool
{
    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->formatClasses(...),
        ];
    }

    /**
     * Formats every class of the tree.
     */
    private function formatClasses(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            $file->rewriteText(self::formatted($file));
        }
    }

    private static function formatted(TreeFile $file): string
    {
        $parsed = ParsedFile::fromCode($file->path, $file->committedCode());
        $loaded = ParsedFile::fromCode($file->path, ResolverRelationshipLayout::loaded($parsed));
        $laidOut = YieldedCommandLayout::wrapped(ResolverConstructorFormat::formatted($loaded));
        $spaced = YieldSpacing::spaced($laidOut);

        return HandlerStepSpacing::formatted(ParsedFile::fromCode($file->path, $spaced));
    }

    // ----------[ Tests ]----------

    /**
     * The resolver-constructors tool on a handler written loosely and one already formatted; nothing is written.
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
                        'a loose constructor gets its resolvers and dependencies dividers',
                        new ResolverConstructors(),
                        ['tests/Fixtures/RefactorTools/ResolverConstructors/UnformattedMemoHandler.php'],
                    ),
                    new ToolFixtureCase(
                        'a constructor already formatted stays as it is',
                        new ResolverConstructors(),
                        ['tests/Fixtures/RefactorTools/ResolverConstructors/FormattedMemoHandler.php'],
                    ),
                ];
            }
        };
    }
}
