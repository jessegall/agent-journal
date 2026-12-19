<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Mcp\Tools\ReadUploadTool;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[ToolTest(ReadUploadTool::class)]
final class ReadUploadToolTest extends EngineTestCase
{
    /**
     * The text of the file.
     */
    private const string NOTES = 'The door is green.';

    /**
     * A picture of one transparent dot, as a PNG file.
     */
    private const string DOT_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    public function test_a_text_file_is_given_as_its_text(): void
    {
        $file = UploadedFile::fake()->createWithContent('notes.txt', self::NOTES);

        $this->readUpload($file)->assertHasNoErrors()->assertSee(self::NOTES);
    }

    public function test_an_image_is_given_as_itself(): void
    {
        $file = UploadedFile::fake()->createWithContent('door.png', base64_decode(self::DOT_PNG));

        $this->readUpload($file)->assertHasNoErrors()->assertSee(self::DOT_PNG);
    }

    public function test_a_file_of_another_type_is_refused(): void
    {
        $file = UploadedFile::fake()->create('plan.pdf', 2, 'application/pdf');

        $this->readUpload($file)->assertHasErrors();
    }

    /**
     * Reads the file given in an inbox of the signed-in member through the tool.
     */
    private function readUpload(UploadedFile $file): mixed
    {
        Storage::fake('uploads');

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$this->actor()]);
        $upload = $this->dispatch(new CreateUploadCommand($inbox->id, CreateUploadData::new($file)));

        return JournalServer::tool(ReadUploadTool::class, [
            'inbox' => $inbox->id,
            'upload' => $upload->id,
        ]);
    }
}
