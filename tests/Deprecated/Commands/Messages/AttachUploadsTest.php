<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Messages;

use App\Messages\Commands\AttachUploads\AttachUploadsCommand;
use App\Messages\Commands\StoreUpload\StoreUploadCommand;
use App\Messages\Dtos\IncomingFile;
use App\Messages\Exceptions\UploadUnavailable;
use App\Messages\Models\Upload;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\FileService;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * A message carries the sender's uploads no message carries yet; another actor's upload, or one already sent, is
 * refused and nothing moves.
 */
#[TestsCommand(AttachUploadsCommand::class)]
final class AttachUploadsTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['messages', 'uploads'];

    public function test_the_message_carries_the_senders_unsent_uploads(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $chat = $this->journal->sharedInboxOf('Owner', 'Planner');
        $uploadId = $this->journal->actAs('Owner')->run(new StoreUploadCommand($this->incomingFile()))->get()->id;
        $message = $this->journal->postMessage('Owner', $chat, 'See the notes.');

        $this->journal->actAs('Owner')->run(new AttachUploadsCommand($message->inbox_id, $message->id, [$uploadId]));

        $this->assertSame($message->id, Upload::query()->findOrFail($uploadId)->message_id);
        $this->assertSame([$uploadId], Upload::query()->acrossActors()->where('message_id', $message->id)->pluck('id')->all());
    }

    public function test_another_actors_upload_and_one_already_sent_are_refused(): void
    {
        $this->journal->owner()->agent('Planner')->sharedInbox('Owner', 'Planner');
        $chat = $this->journal->sharedInboxOf('Owner', 'Planner');
        $uploadId = $this->journal->actAs('Owner')->run(new StoreUploadCommand($this->incomingFile()))->get()->id;
        $first = $this->journal->postMessage('Owner', $chat, 'First.');
        $second = $this->journal->postMessage('Owner', $chat, 'Second.');

        $this->assertThrows(
            fn () => $this->journal->runAs('Planner', new AttachUploadsCommand($first->inbox_id, $first->id, [$uploadId]))->get(),
            UploadUnavailable::class,
        );

        $this->journal->actAs('Owner')->run(new AttachUploadsCommand($first->inbox_id, $first->id, [$uploadId]));

        $this->assertThrows(
            fn () => $this->journal->actAs('Owner')->run(new AttachUploadsCommand($second->inbox_id, $second->id, [$uploadId]))->get(),
            UploadUnavailable::class,
        );
        $this->assertSame($first->id, Upload::query()->acrossActors()->findOrFail($uploadId)->message_id);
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
