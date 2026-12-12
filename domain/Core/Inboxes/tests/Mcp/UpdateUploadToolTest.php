<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\InboxesStore;
use Domain\Core\Inboxes\Mcp\Tools\UpdateUploadTool;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[Tests(UpdateUploadTool::class)]
final class UpdateUploadToolTest extends EngineTestCase
{
    public function test_a_member_shares_a_file_of_the_inbox(): void
    {
        Storage::fake('uploads');
        $member = $this->actor();
        $inboxes = $this->domain(InboxesStore::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$member]);
        $upload = $inboxes->createUpload($member, $inbox->id, CreateUploadData::from(['file' => UploadedFile::fake()->create('notes.txt', 2)]));

        JournalServer::tool(UpdateUploadTool::class, [
            'inbox' => $inbox->id,
            'upload' => $upload->id,
        ])->assertHasNoErrors();

        $this->assertTrue(Inbox::query()->findOrFail($inbox->id)->getUpload($upload->id)->isShared());
    }
}
