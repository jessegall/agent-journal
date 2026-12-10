<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\FileService;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\AttachUploads\AttachUploadsCommand;
use App\Messages\Commands\StoreUpload\StoreUploadCommand;
use App\Messages\Dtos\IncomingFile;
use App\Messages\Models\Message;
use App\Messages\Models\Upload;
use Domain\Chat\Commands\FinishChatRemoval\FinishChatRemovalCommand;
use Domain\Chat\Exceptions\ChatRemovalUnfinished;
use Domain\Chat\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A removed chat's inboxes go with their messages and uploaded files once its agents stopped; while one still runs,
 * nothing is deleted and the removal is refused, so its job runs again.
 */
#[TestsCommand(FinishChatRemovalCommand::class)]
final class FinishChatRemovalTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['messages', 'uploads'];

    public function test_the_inbox_goes_with_its_messages_and_uploaded_files(): void
    {
        $this->journal->owner()->idleAgent('Planner')->sharedInbox('Owner', 'Planner');
        $chat = $this->journal->sharedInboxOf('Owner', 'Planner');
        $upload = $this->uploadedWith($chat);
        $file = FilePath::in(RootFolder::Uploads, $upload->stored_path);
        $agentId = $this->journal->agentCalled('Planner')->id;

        $this->journal->asSystem(new FinishChatRemovalCommand([$chat->id]));

        $this->assertFalse(Inbox::query()->whereKey($chat->id)->exists());
        $this->assertFalse(Message::query()->where('inbox_id', $chat->id)->exists());
        $this->assertFalse(Upload::query()->acrossActors()->whereKey($upload->id)->exists());
        $this->assertFalse($this->app->make(FileService::class)->exists($file));
    }

    public function test_a_running_agent_keeps_the_chat_and_refuses_the_removal(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $chat = $this->journal->sharedInboxOf('Owner', 'Planner');
        $this->journal->postMessage('Owner', $chat, 'See the notes.');
        $agentId = $this->journal->agentCalled('Planner')->id;

        $this->assertThrows(
            fn () => $this->journal->asSystem(new FinishChatRemovalCommand([$chat->id])),
            ChatRemovalUnfinished::class,
        );
        $this->assertTrue(Message::query()->where('inbox_id', $chat->id)->exists());
    }

    private function uploadedWith(Inbox $chat): Upload
    {
        $uploadId = $this->journal->actAs('Owner')->run(new StoreUploadCommand($this->incomingFile()))->get()->id;
        $message = $this->journal->postMessage('Owner', $chat, 'See the notes.');
        $this->journal->actAs('Owner')->run(new AttachUploadsCommand($message->inbox_id, $message->id, [$uploadId]));

        return Upload::query()->acrossActors()->findOrFail($uploadId);
    }

    private function incomingFile(): IncomingFile
    {
        $files = $this->app->make(FileService::class);
        $temporary = FilePath::in(RootFolder::Temporary, 'journal-upload-'.bin2hex(random_bytes(6)));
        $files->write($temporary, 'notes');

        return IncomingFile::from([
            'temporaryPath' => $files->realPath($temporary),
            'name' => 'notes.txt',
            'mimeType' => 'text/plain',
            'size' => 5,
        ]);
    }
}
