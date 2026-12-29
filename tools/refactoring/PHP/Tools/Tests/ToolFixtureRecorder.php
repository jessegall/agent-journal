<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Tests;

use Illuminate\Container\Container;
use Override;
use Tests\Architecture\Engine\PackageFixtureRun;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\RefactorToolRegistry;

/**
 * Records how each registered tool leaves its fixtures: every input of every fixture case is written, as the tool
 * leaves it, to its after copy beside it, which ArchitectureTest then compares against. Read each recorded copy before
 * you keep it: it is what the tool does now, right or wrong.
 */
final class ToolFixtureRecorder extends RefactorTool implements ArgumentReceiver
{
    /**
     * @param  list<string>  $tools
     */
    public function __construct(private readonly array $tools = []) {}

    #[Override]
    public static function fromArguments(array $arguments): static
    {
        return new self($arguments);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->record(...)];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function record(CodebaseTree $tree): void
    {
        $tools = $this->tools === [] ? RefactorToolRegistry::ALL : array_map(
            RefactorToolRegistry::classOf(...),
            $this->tools,
        );

        foreach ($tools as $tool) {
            foreach ($tool::tests()->fixtures() as $case) {
                $this->recordCase($tree, $case);
            }
        }
    }

    /**
     * @param  CodebaseTree  $tree
     * @param  ToolFixtureCase  $case
     * @return void
     */
    private function recordCase(CodebaseTree $tree, ToolFixtureCase $case): void
    {
        foreach ($case->packageFolder as $folder) {
            $this->recordPackage($tree, $case, "{$tree->root()}/{$folder}");

            return;
        }

        $paths = array_map(static fn (string $path): string => $tree->root().'/'.$path, $case->paths);
        $fixtureTree = new CodebaseTree($paths);

        $case->tool->run($fixtureTree, new Committer(false), new Container());

        $created = array_map(static fn (string $path): string => $tree->root().'/'.$path, $case->createdPaths);

        foreach ([...$paths, ...$created] as $path) {
            $after = $tree->textFile(ToolFixtureCase::afterPathOf($path));
            $code = $fixtureTree->codeOf($path);

            if ($code->isEmpty()) {
                $after->rewriteText(contents: '');

                continue;
            }

            $after->rewriteText($code->get());
        }
    }

    /**
     * Makes the after folder of a case on an extension hold what the tool leaves of its before folder.
     */
    private function recordPackage(CodebaseTree $tree, ToolFixtureCase $case, string $folder): void
    {
        $left = PackageFixtureRun::of($case->tool, "{$folder}/before", new Container());
        $recorded = is_dir("{$folder}/after") ? PackageFixtureRun::contentsOf("{$folder}/after") : [];

        foreach (array_diff_key($recorded, $left) as $path => $code) {
            $tree->textFile("{$folder}/after/{$path}")->delete();
        }

        foreach ($left as $path => $code) {
            $tree->textFile("{$folder}/after/{$path}")->rewriteText($code);
        }
    }

    // ----------[ Tests ]----------

    /**
     * The run records every registered tool's fixtures, so only where a copy is kept is proven here.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            public function test_a_recorded_copy_lies_in_the_after_folder_beside_its_input(): void
            {
                $recorded = ToolFixtureCase::afterPathOf('/project/tests/Fixtures/RefactorTools/Tool/Input.php');

                $this->assertSame('/project/tests/Fixtures/RefactorTools/Tool/after/Input.php', $recorded);
            }
        };
    }
}
