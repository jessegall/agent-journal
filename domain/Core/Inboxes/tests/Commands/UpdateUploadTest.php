<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Events\UploadUpdated;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[Tests(UpdateUploadCommand::class)]
final class UpdateUploadTest extends EngineTestCase
{
    public function test_a_member_moves_a_file_to_the_shared_folder(): void
    {
        Storage::fake('uploads');
        $member = $this->actor();
        $inbox = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), [$member]);
        $upload = $this->dispatch(new CreateUploadCommand($member->getKey(), $inbox->id, CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)])));
        $chatPath = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->stored_path;
        $this->recordEvents();

        $this->dispatch(new UpdateUploadCommand($member->getKey(), $inbox->id, $upload->id));

        $shared = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id);
        $this->assertTrue($shared->isShared());
        $this->assertStringEndsWith('/notes.txt', $shared->stored_path);
        Storage::disk('uploads')->assertExists($shared->stored_path);
        Storage::disk('uploads')->assertMissing($chatPath);
        $this->assertRaised(UploadUpdated::class);
    }

    public function test_a_shared_file_is_refused(): void
    {
        Storage::fake('uploads');
        $member = $this->actor();
        $inbox = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), [$member]);
        $upload = $this->dispatch(new CreateUploadCommand($member->getKey(), $inbox->id, CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)])));
        $this->dispatch(new UpdateUploadCommand($member->getKey(), $inbox->id, $upload->id));

        $this->expectExceptionObject(InboxRefused::uploadShared($upload->id));

        $this->dispatch(new UpdateUploadCommand($member->getKey(), $inbox->id, $upload->id));
    }
}
