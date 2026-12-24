<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteUpload\DeleteUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Events\UploadDeleted;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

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
                CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2)),
            ),
        );

        $storedPath = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->stored_path;

        $this->recordEvents();

        $this->dispatch(new DeleteUploadCommand($inbox->id, $upload->id));

        Storage::disk('uploads')->assertMissing($storedPath);

        $this->assertDatabaseMissing('uploads', ['id' => $upload->id]);
        $this->assertRaised(UploadDeleted::class);
    }

    public function test_a_delete_that_is_not_saved_keeps_the_file(): void
    {
        Storage::fake('uploads');

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$this->actor()]);
        $data = CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2));
        $upload = $this->dispatch(new CreateUploadCommand($inbox->id, $data));
        $stored = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->stored_path;

        try {
            DB::transaction(function () use ($inbox, $upload): void {
                $this->dispatch(new DeleteUploadCommand($inbox->id, $upload->id));

                throw new RuntimeException();
            });
        } catch (RuntimeException) {
        }

        $this->assertSame([$stored], Storage::disk('uploads')->allFiles());
    }

    public function test_a_deleted_chat_takes_the_files_of_its_uploads_with_it(): void
    {
        Storage::fake('uploads');

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$this->actor()]);
        $data = CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2));
        $this->dispatch(new CreateUploadCommand($inbox->id, $data));

        $this->assertCount(1, Storage::disk('uploads')->allFiles());

        $this->dispatch(new DeleteInboxCommand($inbox->id));

        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }

    public function test_a_chat_whose_delete_is_not_saved_keeps_its_files(): void
    {
        Storage::fake('uploads');

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$this->actor()]);
        $this->dispatch(
            new CreateUploadCommand($inbox->id, CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2))),
        );

        try {
            DB::transaction(function () use ($inbox): void {
                $this->dispatch(new DeleteInboxCommand($inbox->id));

                throw new RuntimeException();
            });
        } catch (RuntimeException) {
        }

        $this->assertCount(1, Storage::disk('uploads')->allFiles());
    }
}
