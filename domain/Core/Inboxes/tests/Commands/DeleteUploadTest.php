<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Events\UploadDeleted;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[CommandTest(DeleteUploadCommand::class)]
final class DeleteUploadTest extends EngineTestCase
{
    public function test_a_member_deletes_a_file_with_its_stored_copy(): void
    {
        Storage::fake('uploads');

        $member = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$member]);

        $upload = $this->dispatch(
            new CreateUploadCommand(
                $inbox->id,
                CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)]),
            ),
        );

        $storedPath = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->stored_path;

        $this->recordEvents();

        $this->dispatch(new DeleteUploadCommand($inbox->id, $upload->id));

        Storage::disk('uploads')->assertMissing($storedPath);

        $this->assertDatabaseMissing('uploads', ['id' => $upload->id]);
        $this->assertRaised(UploadDeleted::class);
    }
}
