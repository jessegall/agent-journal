<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tools\Refactoring\PHP\Steps\RenameMembersStep;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;

/**
 * Checks that a refused rename leaves every file unchanged.
 */
#[TestSubject(RenameMembersStep::class)]
final class RenameMembersStepTest extends TestCase
{
    public function test_a_selected_package_has_its_member_renamed(): void
    {
        $root = dirname(__DIR__, 2).'/Fixtures/RefactorTools/RenameSelectedPackage';
        $before = $root.'/before';
        $path = $before.'/src/PackageShelf.php';
        $tree = CodebaseTree::ofPackage($before);
        $step = new RenameMembersStep([['method', 'Fixture\\PackageShelf', 'open', 'unlock']], [], '/project');

        $step($tree);

        new Committer(false)->commit($tree, 'rename');

        self::assertSame(file_get_contents($root.'/after/src/PackageShelf.php'), $tree->codeOf($path)->get());
    }

    public function test_a_refused_name_leaves_the_tree_unchanged(): void
    {
        $root = dirname(__DIR__, 2).'/Fixtures/RefactorTools/RenameRefused';
        $path = $root.'/app/Shelf.php';
        $tree = new CodebaseTree([$path]);

        $step = new RenameMembersStep([
            ['method', 'Fixture\\Shelf', 'open', 'unlock'],
            ['method', 'Fixture\\Shelf', 'missing', 'rename'],
        ], [], $root);

        try {
            $step($tree);

            self::fail('The missing method must be refused.');
        } catch (RuntimeException $refusal) {
            self::assertStringContainsString('method Fixture\\Shelf missing rename', $refusal->getMessage());
        }

        self::assertSame([], $tree->changedFiles());
        self::assertSame(file_get_contents($root.'/app/after/Shelf.php'), $tree->codeOf($path)->get());
    }
}
