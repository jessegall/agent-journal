<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Tests\Support\AffectedTests\TraitFiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TraitFiles::class)]
final class TraitFilesTest extends EngineTestCase
{
    public function test_a_changed_class_brings_the_traits_it_uses_and_nothing_else(): void
    {
        $handler = 'domain/Projects/src/Commands/CreateProject/CreateProjectHandler.php';
        $trait = 'domain/Projects/src/Commands/Concerns/RequestsFolderAccess.php';

        $this->assertSame([$trait], TraitFiles::usedBy([$handler], base_path()));
        $this->assertSame([], TraitFiles::usedBy([$handler, $trait], base_path()));
    }

    public function test_a_trait_of_a_library_and_a_file_without_a_trait_bring_nothing(): void
    {
        $files = ['app/Engine/Pruning/Contracts/Prunable.php', 'resources/js/app.ts'];

        $this->assertSame([], TraitFiles::usedBy($files, base_path()));
    }
}
