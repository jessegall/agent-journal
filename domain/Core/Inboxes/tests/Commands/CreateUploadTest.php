<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Bus\CommandCall;
use App\Engine\Bus\Middleware\StageDataMiddleware;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadHandler;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Events\UploadCreated;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\StagedFile;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateUploadCommand::class)]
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

        $data = CreateMessageData::new('See the file', files: [$file]);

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

        $upload = $this->dispatch(
            new CreateUploadCommand($inbox->id, CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2))),
        );

        $storedPath = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->stored_path;

        $this->assertStringStartsWith(Inbox::query()->findOrFail($inbox->id)->uploadFolder().'/', $storedPath);
        $this->assertStringEndsWith('/notes.txt', $storedPath);

        Storage::disk('uploads')->assertExists($storedPath);
    }

    public function test_a_file_whose_message_is_not_saved_leaves_nothing_on_the_disk(): void
    {
        Storage::fake('uploads');

        $inbox = $this->openInbox('Team', [$this->actor()]);
        $data = CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2));

        try {
            DB::transaction(function () use ($inbox, $data): void {
                $this->dispatch(new CreateUploadCommand($inbox->id, $data));

                throw new RuntimeException();
            });
        } catch (RuntimeException) {
        }

        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }

    public function test_a_stored_upload_and_a_message_with_a_file_leave_nothing_in_the_staging_folder(): void
    {
        Storage::fake('uploads');

        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);

        $file = UploadedFile::fake()->create('a.txt', 2);
        $this->dispatch(new CreateUploadCommand($inbox->id, CreateUploadData::new($file)));
        $this->dispatch(new CreateMessageCommand(
            $inbox->id,
            CreateMessageData::new('See the file', files: [UploadedFile::fake()->create('b.txt', 2)]),
        ));

        $this->assertSame([], Storage::disk('uploads')->allFiles(StagedFile::FOLDER));
        $this->assertSame([], Storage::disk('uploads')->directories(StagedFile::FOLDER));
        $this->assertCount(2, Storage::disk('uploads')->allFiles());
    }

    public function test_a_file_is_on_the_disk_before_its_chat_is_read_and_locked(): void
    {
        Storage::fake('uploads');

        $data = CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2));
        $command = new CreateUploadCommand('01NOCHATATALL0000000000000', $data);
        $call = new CommandCall($command, CreateUploadHandler::class);
        $stagedWhileLocking = [];

        new StageDataMiddleware()->handle($call, function () use (&$stagedWhileLocking): null {
            $stagedWhileLocking = Storage::disk('uploads')->allFiles(StagedFile::FOLDER);

            return null;
        });

        $this->assertCount(1, $stagedWhileLocking);
        $this->assertSame([], Storage::disk('uploads')->allFiles(StagedFile::FOLDER));
    }

    public function test_a_command_that_is_done_again_finds_its_file_staged_anew(): void
    {
        Storage::fake('uploads');

        $data = CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2));
        $call = new CommandCall(new CreateUploadCommand('01NOCHATATALL0000000000000', $data), CreateUploadHandler::class);
        $stage = new StageDataMiddleware();
        $store = static fn (): string => $data->stagedFile()->moveInto('chat');

        // The first try stored the file, and took it back with its transaction.
        Storage::disk('uploads')->delete($stage->handle($call, $store));

        Storage::disk('uploads')->assertExists($stage->handle($call, $store));
        $this->assertSame([], Storage::disk('uploads')->allFiles(StagedFile::FOLDER));
    }

    public function test_an_upload_to_a_chat_that_is_not_there_leaves_no_staged_file(): void
    {
        Storage::fake('uploads');
        $this->actor();

        $data = CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2));

        $this->assertThrows(fn () => $this->dispatch(new CreateUploadCommand('01NOCHATATALL0000000000000', $data)));

        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }
}
