<?php

declare(strict_types=1);

namespace Tests\Tools;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\Refactorer;
use Tools\Refactoring\PHP\Tools\Models\RecordDataWriter;

#[TestSubject(RecordDataWriter::class)]
final class RecordDataWriterTest extends EngineTestCase
{
    public function test_a_new_list_item_class_fills_in_no_parent_and_builds_itself(): void
    {
        $fixtures = base_path('tests/Fixtures/RefactorTools/RecordDataNew');
        $folder = storage_path('framework/testing/record-data-'.Str::random(8));

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        File::ensureDirectoryExists("{$folder}/Models");
        File::put("{$folder}/composer.json", '{"name": "acme/crates"}');
        File::copy("{$fixtures}/Models/Crate.php", "{$folder}/Models/Crate.php");

        new Refactorer($this->app)->run([new RecordDataWriter()], CodebaseTree::ofPackage($folder), new Committer(true));

        $this->assertSame(
            File::get("{$fixtures}/Data/after/CrateListItemData.php"),
            File::get("{$folder}/Data/CrateListItemData.php"),
        );

        $this->assertSame(File::get("{$fixtures}/Models/after/Crate.php"), File::get("{$folder}/Models/Crate.php"));
    }
}
