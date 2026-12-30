<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Illuminate\Filesystem\Filesystem;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Tools\Names\NameRenamer;

/**
 * Checks renaming names declared in a selected package.
 */
#[TestSubject(NameRenamer::class)]
final class NameRenamerPackageTest extends EngineTestCase
{
    public function test_an_ignored_package_is_named_with_its_reason(): void
    {
        $root = storage_path('framework/testing/rename-package');
        $files = new Filesystem();

        $files->makeDirectory($root.'/packages/omitted', 0755, true, true);

        $files->put($root.'/.gitignore', "packages/omitted/\n");

        try {
            $tool = NameRenamer::fromArguments([
                '--root='.$root,
                '--path=tests/Fixtures/RefactorTools/RenameSelectedPackage/before/src/PackageShelf.php',
            ]);

            $tree = new CodebaseTree([], $root);

            ob_start();

            $tool->run($tree, new Committer(false), app());

            $output = ob_get_clean();

            self::assertStringContainsString('omitted', $output);
            self::assertStringContainsString('Git ignores', $output);
        } finally {
            $files->deleteDirectory($root);
        }
    }

    public function test_a_selected_package_has_its_method_renamed(): void
    {
        $root = base_path('tests/Fixtures/RefactorTools/RenameSelectedPackage');
        $before = $root.'/before';
        $path = $before.'/src/PackageShelf.php';
        $tree = CodebaseTree::ofPackage($before);
        $tool = NameRenamer::fromArguments(['--map=open:unlock', '--type=method']);

        $tool->run($tree, new Committer(false), app());

        self::assertSame(file_get_contents($root.'/after/src/PackageShelf.php'), $tree->codeOf($path)->get());
    }
}
