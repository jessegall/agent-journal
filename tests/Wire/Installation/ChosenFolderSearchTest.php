<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\UsesTemporaryFolder;
use Tests\TestCase;

#[OverTheWire]
final class ChosenFolderSearchTest extends TestCase
{
    use UsesTemporaryFolder;

    public static function folderCounts(): iterable
    {
        yield 'one match' => [1, '/selected/shop', 1];

        yield 'five matches' => [5, '/selected/shop', 5];

        yield 'two with the same name' => [2, '/selected/shop', 2];

        yield 'more than twenty, then narrowed' => [22, '/selected/shop', 21];

        yield 'none' => [0, '/selected', 0];
    }

    #[DataProvider('folderCounts')]
    public function test_it_searches_for_the_exact_name_and_limits_the_results(
        int $matches,
        string $nested,
        int $expected,
    ): void {
        $this->makeTemporaryFolder('chosen-folder');

        for ($index = 0; $index < $matches; $index++) {
            File::ensureDirectoryExists($this->root."/group-{$index}{$nested}");
        }

        File::ensureDirectoryExists($this->root.'/.hidden/shop');
        File::ensureDirectoryExists($this->root.'/node_modules/shop');
        File::ensureDirectoryExists($this->root.'/other/my-shop');

        $search = $this->search('');
        $this->assertSame(0, $search->getExitCode(), $search->getErrorOutput());
        $this->assertCount($expected, json_decode($search->getOutput(), true, flags: JSON_THROW_ON_ERROR)['hits']);

        if ($matches > 20) {
            $narrowed = $this->search('/group-21');
            $this->assertSame(
                ['hits' => ['/group-21/selected/shop'], 'ok' => true],
                json_decode($narrowed->getOutput(), true, flags: JSON_THROW_ON_ERROR),
            );
        }
    }

    public function test_a_root_that_cannot_be_read_is_reported_as_a_failure(): void
    {
        $this->makeTemporaryFolder('chosen-folder-failed');

        $search = $this->search('/missing');

        $this->assertSame(1, $search->getExitCode());
    }

    private function search(string $within): Process
    {
        $search = new Process([
            PHP_BINARY,
            base_path('.docker/updater/php/find-folder-under-root.php'),
            $this->root,
            $within,
            'shop',
            '21',
        ]);
        $search->run();

        return $search;
    }
}
