<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Shell\Support\FolderRemover;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(FolderRemover::class)]
final class FolderRemoverTest extends EngineTestCase
{
    private const string RELATIVE_COPY = 'cp src/A.php "B.php" && ls .';

    private const string RELATIVE_READ = 'cat A.php B.php';

    private const string OUTSIDE_LIST = 'ls /work/app-2/src /other/work/app/src';

    public function test_a_path_inside_a_folder_loses_it_and_the_folder_itself_becomes_a_dot(): void
    {
        $text = FolderRemover::remove('cp /work/app/src/A.php "/work/app/B.php" && ls /work/app', ['/work/app/']);

        $this->assertSame(self::RELATIVE_COPY, $text);
    }

    public function test_the_longest_folder_goes_first(): void
    {
        $text = FolderRemover::remove('cat /work/app/src/A.php /work/app/B.php', ['/work/app', '/work/app/src']);

        $this->assertSame(self::RELATIVE_READ, $text);
    }

    public function test_a_folder_whose_name_only_starts_the_same_stays(): void
    {
        $text = FolderRemover::remove(self::OUTSIDE_LIST, ['/work/app', '']);

        $this->assertSame(self::OUTSIDE_LIST, $text);
    }
}
