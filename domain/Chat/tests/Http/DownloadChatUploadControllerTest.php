<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Http\Controllers\DownloadChatUploadController;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DownloadChatUploadController::class)]
final class DownloadChatUploadControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_member_of_the_chat_downloads_its_file_and_nobody_else_finds_it(): void
    {
        $address = $this->addressOfFile($this->actor());

        $this->get($address)->assertDownload('notes.txt');

        $this->withExceptionHandling()->actingAs($this->newActor());
        $this->get($address)->assertNotFound();
    }

    /**
     * Where a file in a chat of the user alone is read.
     */
    private function addressOfFile(Actor $user): string
    {
        Storage::fake('uploads');

        $chat = $this->openInbox('Talk', [$user]);
        $file = UploadedFile::fake()->createWithContent('notes.txt', 'Read me');
        $upload = $this->dispatch(new CreateUploadCommand($chat->id, CreateUploadData::new($file)));

        return route('chats.uploads.show', [$chat->id, $upload->id]);
    }
}
