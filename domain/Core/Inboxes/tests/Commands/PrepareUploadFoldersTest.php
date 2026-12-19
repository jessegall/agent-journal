<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\PrepareUploadFolders\PrepareUploadFoldersCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[CommandTest(PrepareUploadFoldersCommand::class)]
final class PrepareUploadFoldersTest extends EngineTestCase
{
    public function test_the_shared_folder_and_those_of_the_members_inboxes_with_a_file_are_made(): void
    {
        $disk = Storage::fake('uploads');
        $member = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $withFile = $inboxes->create(label: 'Talk', members: [$member]);

        $inboxes->create(label: 'Empty', members: [$member]);
        $inboxes->create(label: 'Elsewhere', members: [$this->newActor()]);

        $inboxes->send($withFile->id, 'Read this', files: UploadedFile::fake()->create('notes.txt', 2));

        $folders = $this->dispatch(new PrepareUploadFoldersCommand($member->actorId()));

        $this->assertCount(2, $folders);
        $this->assertSame(Upload::SHARED_FOLDER, $folders[0]->name);
        $this->assertTrue($disk->directoryExists($folders[0]->name));
        $this->assertStringContainsString($withFile->id, $folders[1]->name);
    }
}
