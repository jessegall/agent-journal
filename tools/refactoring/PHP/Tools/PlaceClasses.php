<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\Placement;
use Tests\Architecture\Validators\PlacementValidator;
use Tools\Refactoring\PHP\Steps\DropUnusedImports;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what LocationTest finds: moves each free class of app to where its users meet, a value into its type folder
 * and a Laravel Data support class several subjects use into App\Data\<Kind>, as Placement lists them.
 */
final class PlaceClasses extends RefactorTool
{
    private readonly string $root;

    // ----------[ Steps ]----------

    public function __construct()
    {
        $this->root = dirname(__DIR__, 4);
    }

    protected function steps(): array
    {
        return [
            $this->moveToPlaces(...),
            DropUnusedImports::class,
        ];
    }

    private function moveToPlaces(CodebaseTree $tree): void
    {
        $codeRoots = Placement::placementCodeRoots($this->root);
        $facts = [];

        foreach (ArchitectureTester::findingsInFolders(PlacementValidator::class, $codeRoots) as $path => $fileFacts) {
            $facts[$path] = $fileFacts[0] ?? [];
        }

        $moves = [];

        foreach (Placement::placementLines($facts, $this->root, ['--list'])['lines'] as $line) {
            [$class, $target] = explode(' ', $line);
            $moves[$class] = $target;
        }

        if ($moves !== []) {
            new MoveClassesStep($moves, $this->root)($tree);
        }
    }

    // ----------[ Tests ]----------

    /**
     * A class outside app that Placement has no place for stays where it is, and nothing is written.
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
                        'A class outside app that Placement has no place for stays where it is.',
                        new PlaceClasses(),
                        ['tests/Fixtures/RefactorTools/PlaceClasses/Stamp.php'],
                    ),
                ];
            }
        };
    }
}
