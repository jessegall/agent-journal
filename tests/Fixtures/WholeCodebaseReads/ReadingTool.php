<?php

declare(strict_types=1);

namespace Tests\Fixtures\WholeCodebaseReads;

use PhpParser\Node\Stmt\Class_;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\TreeFile;

final class ReadingTool
{
    public function readsEverything(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            $file->markChanged();
        }

        foreach ($tree->nodesOf(Class_::class) as $class) {
            $class[1]->markChanged();
        }
    }

    public function readsByWords(CodebaseTree $tree, TreeFile $file): void
    {
        foreach ($tree->files(['Option']) as $named) {
            $named->markChanged();
        }

        foreach ($tree->nodesOf(Class_::class, 'Lamp') as $class) {
            $class[1]->markChanged();
        }

        foreach ($file->nodesOf(Class_::class) as $class) {
            $class->getStartLine();
        }
    }

    public function readsTheSameFilesAgain(CodebaseTree $tree): void
    {
        foreach ($tree->files(['Option']) as $file) {
            $file->markChanged();
        }
    }

    #[AllowsEveryFile('it formats every file')]
    public function readsEverythingOnPurpose(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            $file->markChanged();
        }
    }
}
