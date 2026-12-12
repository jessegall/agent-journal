<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Http\Controllers\ShareChatUploadController;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\InboxesStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[Tests(ShareChatUploadController::class)]
final class ShareChatUploadControllerTest extends EngineTestCase
{
    public function test_a_file_of_the_viewers_chat_moves_to_the_shared_folder(): void
    {
        Storage::fake('uploads');
        $viewer = $this->actor();
        $chat = $this->domain(InboxesStore::class)->create(CreateInboxData::from(['label' => 'Talk']), [$viewer]);
        $file = UploadedFile::fake()->create('plan.pdf', 3);
        $upload = $this->dispatch(new CreateUploadCommand($viewer->getKey(), $chat->id, CreateUploadData::from(['file' => $file])));

        $this->from(route('files.index'))->post(route('chats.uploads.share', [
            $chat->id,
            $upload->id,
        ]))->assertRedirect(route('files.index'));

        $this->assertTrue($this->domain(InboxesStore::class)->uploadOf($viewer, $chat->id, $upload->id)->isShared());
    }
}
