<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Messages\Dtos\IncomingFile;
use App\Messages\Models\Message;
use App\Messages\Models\Upload;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\FileService;
use Domain\Chat\Commands\PostChatMessage\PostChatMessageCommand;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * The composer's message is posted into the chat with the files attached to it, each kept as the sender's upload the
 * message carries; a message without files posts as before.
 */
#[TestsCommand(PostChatMessageCommand::class)]
final class PostChatMessageTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['messages', 'uploads'];

    private const string BYTES = 'hello';

    private const string BODY = 'See the notes.';

    public function test_the_message_is_sent_carrying_each_attached_file(): void
    {
        $inbox = $this->journal->owner()->inboxCalled('Owner');
        $files = $this->app->make(FileService::class);

        $messageId = $this->journal->actAs('Owner')->run(new PostChatMessageCommand(
            $inbox->id,
            self::BODY,
            null,
            [$this->incomingFile($files, 'notes.txt'), $this->incomingFile($files, 'plan.txt')],
        ))->get()->id;

        $message = Message::query()->findOrFail($messageId);
        $uploads = Upload::query()->acrossActors()->where('message_id', $messageId)->orderBy('name')->get();
        $this->assertSame(self::BODY, $message->body);
        $this->assertSame(['notes.txt', 'plan.txt'], $uploads->pluck('name')->all());
        $stored = $uploads->map(
            fn (Upload $upload) => $files->read(FilePath::in(RootFolder::Uploads, $upload->stored_path)),
        );
        $this->assertSame([self::BYTES, self::BYTES], $stored->all());
    }

    public function test_a_message_without_files_is_sent_carrying_none(): void
    {
        $inbox = $this->journal->owner()->inboxCalled('Owner');

        $messageId = $this->journal->actAs('Owner')->run(new PostChatMessageCommand($inbox->id, 'Hello.'))->get()->id;

        $this->assertSame('Hello.', Message::query()->findOrFail($messageId)->body);
        $this->assertSame(0, Upload::query()->acrossActors()->count());
    }

    private function incomingFile(FileService $files, string $name): IncomingFile
    {
        $temporary = FilePath::in(RootFolder::Temporary, 'journal-upload-'.bin2hex(random_bytes(6)));
        $files->write($temporary, self::BYTES);

        return IncomingFile::from([
            'temporaryPath' => $files->realPath($temporary),
            'name' => $name,
            'mimeType' => 'text/plain',
            'size' => strlen(self::BYTES),
        ]);
    }
}
