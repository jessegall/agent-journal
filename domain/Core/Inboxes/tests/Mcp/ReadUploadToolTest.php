<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Mcp\Tools\ReadUploadTool;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadUploadTool::class)]
final class ReadUploadToolTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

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

    public function test_a_file_no_tool_shows_comes_with_its_path_and_a_line_that_fetches_it(): void
    {
        $bytes = 'PK as a zip begins';
        $file = UploadedFile::fake()->createWithContent('Archive.zip', $bytes);

        $answer = $this->readUpload($file)->assertHasNoErrors();
        $upload = Upload::queryUnder(Inbox::query())->sole()->asResource();

        $answer->assertSee([$upload->containerPath(), hash('sha256', $bytes), "upload-{$upload->id}.zip"]);

        $this->signOut();

        $this->assertSame($bytes, $this->get($this->addressIn($answer))->assertOk()->streamedContent());
    }

    public function test_the_name_a_user_gave_a_file_never_stands_in_the_shell_line(): void
    {
        $file = UploadedFile::fake()->createWithContent('a.zip$(touch x)', 'PK');

        $answer = $this->readUpload($file)->assertHasNoErrors();

        preg_match('/^curl .*$/m', self::textOf($answer), $line);

        $this->assertStringNotContainsString('touch', $line[0]);
        $this->assertStringContainsString('.zip" ', $line[0]);
    }

    public function test_a_file_of_a_chat_the_agent_is_not_in_is_refused(): void
    {
        $file = UploadedFile::fake()->createWithContent('Archive.zip', 'PK');

        $this->actor();

        $this->readUpload($file, new Some($this->agentActor()))->assertHasErrors()->assertDontSee('/uploads/');
        $this->readUpload($file, new Some($this->newActor()))->assertHasNoErrors();
    }

    /**
     * What the tool answered.
     */
    private static function textOf(TestResponse $answer): string
    {
        return (fn (): string => implode("\n", $this->content()))->call($answer);
    }

    /**
     * The address the shell line of the answer fetches.
     */
    private function addressIn(TestResponse $answer): string
    {
        preg_match("/'(http[^']+)'/", self::textOf($answer), $found);

        return $found[1];
    }

    /**
     * Reads the file given in an inbox of the signed-in member through the tool, as another reader when one is given.
     *
     * @param  UploadedFile  $file
     * @param  Option<Actor>  $reader
     * @return TestResponse
     */
    private function readUpload(UploadedFile $file, Option $reader = new None()): TestResponse
    {
        Storage::fake('uploads');
        $member = $this->actor();
        $inbox = $this->openInbox('Team', [$member]);
        $upload = $this->dispatch(new CreateUploadCommand($inbox->id, CreateUploadData::new($file)));

        return $this->asActor($reader->getOrElse($member), static fn (): TestResponse => JournalServer::tool(
            ReadUploadTool::class,
            [
                'inbox' => $inbox->id,
                'upload' => $upload->id,
            ],
        ));
    }
}
