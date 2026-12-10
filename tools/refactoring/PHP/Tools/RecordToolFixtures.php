<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Illuminate\Container\Container;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RefactorTools;

/**
 * Records how each registered tool leaves its fixtures: every input of every fixture case is written, as the tool
 * leaves it, to its after copy beside it, which ArchitectureTest then compares against. Read each recorded copy before
 * you keep it: it is what the tool does now, right or wrong.
 */
final class RecordToolFixtures extends RefactorTool
{
    protected function steps(): array
    {
        return [
            $this->record(...),
        ];
    }

    private function record(CodebaseTree $tree): void
    {
        foreach (RefactorTools::ALL as $tool) {
            foreach ($tool::tests()->fixtures() as $case) {
                $this->recordCase($tree, $case);
            }
        }
    }

    private function recordCase(CodebaseTree $tree, ToolFixtureCase $case): void
    {
        $paths = array_map(static fn (string $path): string => $tree->root().'/'.$path, $case->paths);
        $fixtureTree = new CodebaseTree($paths);
        $case->tool->run($fixtureTree, new Committer(false), new Container());

        foreach ($paths as $path) {
            $tree->textFile(ToolFixtureCase::afterPathOf($path))->rewriteText($fixtureTree->codeOf($path));
        }
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase {};
    }
}
