<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Data\CreateChatMessageData;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOption\None;

#[Tests(CreateChatMessageCommand::class)]
final class CreateChatMessageTest extends EngineTestCase
{
    private const string BODY = 'Read this';

    public function test_a_message_is_written_with_the_files_sent_with_it(): void
    {
        Storage::fake('uploads');

        $actor = $this->actor();
        $chat = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$actor]);
        $file = UploadedFile::fake()->createWithContent('notes.txt', 'Keep it short');
        $data = CreateChatMessageData::from(['body' => self::BODY, 'files' => [$file]]);

        $this->dispatch(new CreateChatMessageCommand($chat->id, $data, None::create()));

        $message = $this->domain(InboxesApi::class)->findOrFail($chat->id)->allMessages()->sole();

        $this->assertSame(self::BODY, $message->body);
        $this->assertDatabaseCount('uploads', 1);
        $this->assertDatabaseHas('uploads', ['inbox_id' => $chat->id, 'message_id' => $message->id]);
    }
}
