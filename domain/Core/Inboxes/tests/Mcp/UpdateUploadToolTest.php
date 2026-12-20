<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Mcp\Tools\UpdateUploadTool;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(UpdateUploadTool::class)]
final class UpdateUploadToolTest extends EngineTestCase
{
    public function test_a_member_shares_a_file_of_the_inbox(): void
    {
        Storage::fake('uploads');

        $member = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$member]);

        $upload = $this->dispatch(
            new CreateUploadCommand($inbox->id, CreateUploadData::new(UploadedFile::fake()->create('notes.txt', 2))),
        );

        JournalServer::tool(UpdateUploadTool::class, [
            'inbox' => $inbox->id,
            'upload' => $upload->id,
        ])->assertHasNoErrors();

        $this->assertTrue(Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->isShared());
    }
}
