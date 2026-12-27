<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Archives;

use Domain\Toolkits\Archives\ArchiveInspector;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesTemporaryFolders;

#[TestSubject(ArchiveInspector::class)]
final class ArchiveInspectorTest extends EngineTestCase
{
    use LeavesTemporaryFolders;

    public function test_an_archive_whose_check_was_cut_off_goes_after_an_hour(): void
    {
        $this->assertLeftFoldersGo(storage_path('app/private/toolkits/archives'), 3_600);
    }
}
