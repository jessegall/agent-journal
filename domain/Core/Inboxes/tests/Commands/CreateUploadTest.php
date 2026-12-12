<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Events\UploadCreated;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOption\None;

#[Tests(CreateUploadCommand::class)]
final class CreateUploadTest extends EngineTestCase
{
    public function test_a_stored_file_is_given_to_the_message_that_names_it(): void
    {
        Storage::fake('uploads');
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);
        $this->recordEvents();

        $upload = $this->dispatch(new CreateUploadCommand($writer->getKey(), $inbox->id, CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)])));
        $command = new CreateMessageCommand($writer->getKey(), $inbox->id, CreateMessageData::from(['body' => 'See the file']), None::create(), [$upload->id]);
        $message = $this->dispatch($command);

        $this->assertDatabaseHas('uploads', ['id' => $upload->id, 'name' => 'notes.txt', 'message_id' => $message->id]);
        $this->assertRaised(UploadCreated::class);
    }

    public function test_a_file_is_kept_in_the_folder_of_its_inbox_under_its_name(): void
    {
        Storage::fake('uploads');
        $writer = $this->actor();
        $inbox = $this->inboxWith($writer);

        $upload = $this->dispatch(new CreateUploadCommand($writer->getKey(), $inbox->id, CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)])));

        $storedPath = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->stored_path;
        $this->assertStringStartsWith(Inbox::query()->findOrFail($inbox->id)->uploadFolder().'/', $storedPath);
        $this->assertStringEndsWith('/notes.txt', $storedPath);
        Storage::disk('uploads')->assertExists($storedPath);
    }

    private function inboxWith(Actor ...$members): InboxResource
    {
        return $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Team']), $members);
    }
}
