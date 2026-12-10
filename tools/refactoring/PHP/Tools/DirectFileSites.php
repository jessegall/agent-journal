<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use Illuminate\Container\Container;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Support\DirectFileAccess;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Writes the list of direct file access sites outside the Files area, as DirectFileAccessTest compares the code with it.
 */
final class DirectFileSites extends RefactorTool
{
    // ----------[ Steps ]----------

    protected function steps(): array
    {
        return [
            $this->writeList(...),
        ];
    }

    private function writeList(CodebaseTree $tree): void
    {
        $root = base_path();
        $list = $tree->textFile("{$root}/".DirectFileAccess::WAITING_LIST);

        $list->rewriteText(DirectFileAccess::across($root)->outsideTheFilesArea()->listText());
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests: the list the tool writes is the one the project's direct file access sites give.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            public function test_the_waiting_list_holds_the_sites_outside_the_files_area(): void
            {
                $root = base_path();
                $path = "{$root}/".DirectFileAccess::WAITING_LIST;
                $tree = new CodebaseTree([]);

                new DirectFileSites()->run($tree, new Committer(false), new Container());

                $expected = DirectFileAccess::across($root)->outsideTheFilesArea()->listText();

                $this->assertSame($expected, $tree->codeOf($path));
            }
        };
    }
}
