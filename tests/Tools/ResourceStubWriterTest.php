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
use Tools\Refactoring\PHP\Tools\Models\ResourceStubWriter;

#[TestSubject(ResourceStubWriter::class)]
final class ResourceStubWriterTest extends EngineTestCase
{
    public function test_a_model_whose_resource_is_not_there_gets_an_empty_one(): void
    {
        $fixtures = base_path('tests/Fixtures/RefactorTools/ResourceStubs');
        $folder = storage_path('framework/testing/resource-stubs-'.Str::random(8));

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/composer.json", '{"name": "acme/crates", "autoload": {"psr-4": {"Tests\\\\Fixtures\\\\RefactorTools\\\\ResourceStubs\\\\": ""}}}');

        foreach (['Models/Crate.php', 'Models/Lid.php', 'Resources/LidResource.php'] as $name) {
            File::ensureDirectoryExists(dirname("{$folder}/{$name}"));

            File::copy("{$fixtures}/{$name}", "{$folder}/{$name}");
        }

        new Refactorer($this->app)->run([new ResourceStubWriter()], CodebaseTree::ofPackage($folder), new Committer(true));

        $this->assertSame(
            File::get("{$fixtures}/Resources/after/CrateResource.php"),
            File::get("{$folder}/Resources/CrateResource.php"),
        );

        $this->assertSame(
            File::get("{$fixtures}/Resources/LidResource.php"),
            File::get("{$folder}/Resources/LidResource.php"),
        );
    }
}
