<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Messages;

use App\Deprecated\Actors\ActorReference;
use App\Messages\Commands\StoreUpload\StoreUploadCommand;
use App\Messages\Dtos\IncomingFile;
use App\Messages\Models\Upload;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\FileService;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * A file a request brought moves from the temporary folder into the uploads root folder and becomes its sender's upload,
 * which no message carries yet.
 */
#[TestsCommand(StoreUploadCommand::class)]
final class StoreUploadTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['uploads'];

    private const string BYTES = 'hello';

    public function test_the_sent_file_is_kept_in_the_uploads_root_folder_as_the_senders_upload(): void
    {
        $this->journal->owner();
        $files = $this->app->make(FileService::class);
        $temporary = FilePath::in(RootFolder::Temporary, 'journal-upload-'.bin2hex(random_bytes(6)));
        $files->write($temporary, self::BYTES);
        $incoming = IncomingFile::from([
            'temporaryPath' => $files->realPath($temporary),
            'name' => 'notes.txt',
            'mimeType' => 'text/plain',
            'size' => strlen(self::BYTES),
        ]);

        $uploadId = $this->journal->actAs('Owner')->run(new StoreUploadCommand($incoming))->get()->id;

        $upload = Upload::query()->findOrFail($uploadId);
        $this->assertSame(
            ['notes.txt', 'text/plain', strlen(self::BYTES)],
            [$upload->name, $upload->mime_type, $upload->size],
        );
        $this->assertNull($upload->message_id);
        $this->assertTrue(ActorReference::of($this->journal->ownerUser())->isSameAs($upload->owningActor()));
        $this->assertSame(self::BYTES, $files->read(FilePath::in(RootFolder::Uploads, $upload->stored_path)));
        $this->assertFalse($files->exists($temporary));
    }
}
