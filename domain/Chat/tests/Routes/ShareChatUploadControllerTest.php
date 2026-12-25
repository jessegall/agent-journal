<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use App\Engine\Options\Option;
use Domain\Chat\Http\Controllers\ShareChatUploadController;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Core\Inboxes\UploadFilters;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ShareChatUploadController::class)]
final class ShareChatUploadControllerTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_file_of_the_viewers_chat_moves_to_the_shared_folder(): void
    {
        Storage::fake('uploads');

        $viewer = $this->actor();
        $chat = $this->openInbox('Talk', [$viewer]);
        $file = UploadedFile::fake()->create('plan.pdf', 3);
        $upload = $this->dispatch(new CreateUploadCommand($chat->id, CreateUploadData::new($file)));

        $this->from(route('files.index'))->post(route('chats.uploads.share', [
            $chat->id,
            $upload->id,
        ]))->assertRedirect(route('files.index'));

        $condition = Option::fromValue(
            $this->domain(InboxesApi::class)->findUploads(
                UploadFilters::inInbox($chat->id)->only($upload->id),
            )->first(),
        )
            ->get()
            ->isShared();

        $this->assertTrue(
            $condition,
        );
    }
}
