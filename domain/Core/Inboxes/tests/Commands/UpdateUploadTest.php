<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Commands\UpdateUpload\UpdateUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Events\UploadShared;
use Domain\Core\Inboxes\Exceptions\InboxRefused;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

#[CommandTest(UpdateUploadCommand::class)]
final class UpdateUploadTest extends EngineTestCase
{
    public function test_a_member_moves_a_file_to_the_shared_folder(): void
    {
        Storage::fake('uploads');

        $member = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$member]);

        $upload = $this->dispatch(
            new CreateUploadCommand(
                $inbox->id,
                CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)]),
            ),
        );

        $chatPath = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->stored_path;

        $this->recordEvents();

        $this->dispatch(new UpdateUploadCommand($inbox->id, $upload->id));

        $shared = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id);

        $this->assertTrue($shared->isShared());
        $this->assertStringEndsWith('/notes.txt', $shared->stored_path);

        Storage::disk('uploads')->assertExists($shared->stored_path);
        Storage::disk('uploads')->assertMissing($chatPath);

        $this->assertRaised(UploadShared::class);
    }

    public function test_a_shared_file_is_refused(): void
    {
        Storage::fake('uploads');

        $member = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$member]);

        $upload = $this->dispatch(
            new CreateUploadCommand(
                $inbox->id,
                CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)]),
            ),
        );

        $this->dispatch(new UpdateUploadCommand($inbox->id, $upload->id));

        $this->expectExceptionObject(InboxRefused::uploadShared($upload->id));

        $this->dispatch(new UpdateUploadCommand($inbox->id, $upload->id));
    }

    public function test_a_move_that_is_not_saved_leaves_the_file_where_it_was(): void
    {
        Storage::fake('uploads');

        $inbox = $this->domain(InboxesApi::class)->create(label: 'Team', members: [$this->actor()]);
        $file = CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)]);
        $upload = $this->dispatch(new CreateUploadCommand($inbox->id, $file));
        $stored = Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->stored_path;

        try {
            DB::transaction(function () use ($inbox, $upload): void {
                $this->dispatch(new UpdateUploadCommand($inbox->id, $upload->id));

                throw new RuntimeException();
            });
        } catch (RuntimeException) {
        }

        $this->assertSame([$stored], Storage::disk('uploads')->allFiles());
    }
}
