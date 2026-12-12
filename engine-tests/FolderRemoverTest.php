<?php

declare(strict_types=1);

namespace EngineTests;

use App\Engine\Shell\Support\FolderRemover;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(FolderRemover::class)]
final class FolderRemoverTest extends EngineTestCase
{
    public function test_a_path_inside_a_folder_loses_it_and_the_folder_itself_becomes_a_dot(): void
    {
        $text = FolderRemover::remove('cp /work/app/src/A.php "/work/app/B.php" && ls /work/app', ['/work/app/']);

        $this->assertSame('cp src/A.php "B.php" && ls .', $text);
    }

    public function test_the_longest_folder_goes_first(): void
    {
        $text = FolderRemover::remove('cat /work/app/src/A.php /work/app/B.php', ['/work/app', '/work/app/src']);

        $this->assertSame('cat A.php B.php', $text);
    }

    public function test_a_folder_whose_name_only_starts_the_same_stays(): void
    {
        $text = FolderRemover::remove('ls /work/app-2/src /other/work/app/src', ['/work/app', '']);

        $this->assertSame('ls /work/app-2/src /other/work/app/src', $text);
    }
}
