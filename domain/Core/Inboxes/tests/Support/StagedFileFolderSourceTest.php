<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Support;

use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Support\StagedFileFolderSource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\LeavesTemporaryFolders;

#[TestSubject(StagedFileFolderSource::class)]
final class StagedFileFolderSourceTest extends EngineTestCase
{
    use LeavesTemporaryFolders;

    public function test_a_sent_file_that_never_reached_its_chat_goes_after_an_hour(): void
    {
        $this->assertLeftFoldersGo(Upload::disk()->path('staging'), 3_600);
    }
}
