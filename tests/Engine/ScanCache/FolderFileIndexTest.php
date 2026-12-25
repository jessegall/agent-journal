<?php

declare(strict_types=1);

namespace Tests\Engine\ScanCache;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FolderFileIndex;

/**
 * The files the rules read are the same whether their folder is walked itself or taken from the folder around it.
 */
#[EngineTest(FolderFileIndex::class)]
final class FolderFileIndexTest extends EngineTestCase
{
    /**
     * @param  string  $folder
     * @param  non-empty-list<string>  $patterns
     */
    #[DataProvider('folders')]
    public function test_a_folder_holds_the_files_a_walk_of_it_finds(string $folder, array $patterns): void
    {
        $walked = DomainFileReader::matching([base_path($folder)], $patterns);

        $this->assertNotEmpty($walked);
        $this->assertSame($walked, FolderFileIndex::matching(base_path($folder), $patterns));
        $this->assertSame($walked, FolderFileIndex::matching(base_path($folder).'/', $patterns));
    }

    public function test_the_php_files_of_several_folders_stand_in_one_order(): void
    {
        $folders = [base_path('tools/refactoring'), base_path('routes'), base_path('no-such-folder')];

        $this->assertSame(DomainFileReader::in($folders), FolderFileIndex::phpFilesIn($folders));
    }

    public function test_a_folder_that_is_not_there_holds_no_files(): void
    {
        $this->assertSame([], FolderFileIndex::matching(base_path('tools/no-such-folder'), ['*.php']));
        $this->assertSame([], FolderFileIndex::matching(base_path('no-such-folder'), ['*.php']));
    }

    /**
     * @return array<string, array{string, non-empty-list<string>}>
     */
    public static function folders(): array
    {
        return [
            'a whole folder of code' => ['tools', ['*.php']],
            'a folder inside it' => ['tools/refactoring/PHP', ['*.php']],
            'files of two sorts' => ['resources/js/shared', ['*.ts', '*.vue']],
            'a folder written with a dot' => ['tools/refactoring/PHP/.', ['*.php']],
            'a folder of no code' => ['routes', ['*.php']],
        ];
    }
}
