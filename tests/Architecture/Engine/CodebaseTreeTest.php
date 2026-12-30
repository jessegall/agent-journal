<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\ScanCache\ScanCache;
use Tools\Refactoring\PHP\Support\CodebaseTree;

/**
 * Checks that the tree reuses a file read by a scan.
 */
#[TestSubject(CodebaseTree::class)]
final class CodebaseTreeTest extends TestCase
{
    public function test_a_scanned_file_is_not_read_again(): void
    {
        $files = new Filesystem();
        $path = tempnam(sys_get_temp_dir(), 'rename-read-');

        $files->put($path, '<?php class ReadOnce {}');

        ScanCache::forget();

        ScanCache::contentsOf($path);

        $files->delete($path);

        $tree = new CodebaseTree([$path]);

        self::assertCount(1, iterator_to_array($tree->files()));

        ScanCache::forget();
    }
}
