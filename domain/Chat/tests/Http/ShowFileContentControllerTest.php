<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Http;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Http\Controllers\ShowFileContentController;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShowFileContentController::class)]
final class ShowFileContentControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_member_of_the_chat_and_every_other_user_read_its_file(): void
    {
        $address = $this->addressOfFile($this->actor());

        $this->get($address)->assertOk()->assertStreamedContent('Read me');

        $this->actingAs($this->newActor());
        $this->get($address)->assertOk();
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

        return route('files.content', $upload->id);
    }
}
