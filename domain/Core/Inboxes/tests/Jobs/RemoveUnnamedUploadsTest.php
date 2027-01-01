<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Jobs;

use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Jobs\RemoveUnnamedUploads;
use Domain\Core\Inboxes\Resources\UploadResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveUnnamedUploads::class)]
final class RemoveUnnamedUploadsTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_after_a_day_only_the_sent_files_no_message_names_are_gone(): void
    {
        Storage::fake('uploads');

        $inbox = $this->inboxWith($this->actor());
        $unnamed = $this->sent($inbox->id, 'unnamed.txt', expires: true);
        $named = $this->sent($inbox->id, 'named.txt', expires: true);
        $given = $this->sent($inbox->id, 'given.txt', expires: false);

        $data = CreateMessageData::new("Here it is: upload:{$named->id}");

        $this->dispatch(new CreateMessageCommand($inbox->id, $data));
        $this->travel(25)->hours();
        $this->app->call([new RemoveUnnamedUploads(), 'handle']);

        $this->assertDatabaseMissing('uploads', ['id' => $unnamed->id]);
        $this->assertDatabaseHas('uploads', ['id' => $named->id]);
        $this->assertDatabaseHas('uploads', ['id' => $given->id]);
    }

    private function sent(string $inboxId, string $name, bool $expires): UploadResource
    {
        $data = CreateUploadData::new(UploadedFile::fake()->createWithContent($name, 'Read me'));

        return $this->dispatch(new CreateUploadCommand($inboxId, $data, $expires));
    }
}
