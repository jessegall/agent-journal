<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Events\UploadCreated;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

#[CommandTest(CreateUploadCommand::class)]
final class CreateUploadTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_file_sent_with_a_message_is_stored_as_its_upload(): void
    {
        Storage::fake('uploads');

        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);

        $this->recordEvents();

        $file = UploadedFile::fake()->create('notes.txt', 2);

        $data = CreateMessageData::from([
            'body' => 'See the file',
            'files' => [$file],
        ]);

        $message = $this->dispatch(new CreateMessageCommand($inbox->id, $data));

        $this->assertDatabaseHas('uploads', [
            'inbox_id' => $inbox->id,
            'name' => 'notes.txt',
            'message_id' => $message->id,
        ]);

        $this->assertRaised(UploadCreated::class);
    }

    public function test_a_file_is_kept_in_the_folder_of_its_inbox_under_its_name(): void
    {
        Storage::fake('uploads');

        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);

        $upload = $this->dispatch(new CreateUploadCommand($inbox->id, CreateUploadData::from([
            'file' => UploadedFile::fake()->create('notes.txt', 2),
        ])));

        $storedPath = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->stored_path;

        $this->assertStringStartsWith(Inbox::query()->findOrFail($inbox->id)->uploadFolder().'/', $storedPath);
        $this->assertStringEndsWith('/notes.txt', $storedPath);

        Storage::disk('uploads')->assertExists($storedPath);
    }

    public function test_a_file_whose_message_is_not_saved_leaves_nothing_on_the_disk(): void
    {
        Storage::fake('uploads');

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$this->actor()]);
        $file = CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)]);

        try {
            DB::transaction(function () use ($inbox, $file): void {
                $this->dispatch(new CreateUploadCommand($inbox->id, $file));

                throw new RuntimeException();
            });
        } catch (RuntimeException) {
        }

        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }
}
