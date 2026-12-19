<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\Contracts\ActorsApi;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

#[Tests(MessageTextWriter::class)]
final class MessageTextWriterTest extends EngineTestCase
{
    public function test_an_agent_in_a_container_is_given_the_files_path_there(): void
    {
        [$text, $upload] = $this->textOfMessageWithFile(StreamJsonDriver::class);

        $path = $this->app->make(UploadMountResolver::class)->containerPathOf($upload);

        $this->assertStringContainsString($path, $text);
    }

    public function test_an_agent_on_the_users_machine_is_told_to_read_the_file_with_the_tool(): void
    {
        [$text, $upload] = $this->textOfMessageWithFile(TerminalDriver::class);

        $heading = __('agents.messages.text.attachment_of.tool_heading', [
            'upload' => $upload->name,
            'inbox' => $upload->inboxId,
            'id' => $upload->id,
        ]);

        $this->assertStringContainsString($heading, $text);
    }

    public function test_messages_come_with_the_message_they_reply_to_and_their_files_read_at_once(): void
    {
        Storage::fake('uploads');

        $inboxes = $this->domain(InboxesApi::class);
        $reader = $this->newActor();
        $inbox = $inboxes->create(label: 'Team', members: [$this->actor(), $reader]);
        $question = $inboxes->send($inbox->id, 'Which port?');

        $reply = $inboxes->send(
            $inbox->id,
            'The one in the file.',
            $question->id,
            files: UploadedFile::fake()->createWithContent('port.txt', 'It is 8080.'),
        );

        $secondReply = $inboxes->send($inbox->id, 'Or the next one.', $reply->id);
        $writer = $this->app->make(MessageTextWriter::class);

        DB::enableQueryLog();

        $writer->textsOf($inbox->id, [$reply->id], $reader);

        $readsForOne = count(DB::getQueryLog());

        DB::flushQueryLog();

        $text = $writer->textsOf($inbox->id, [$question->id, $reply->id, $secondReply->id], $reader)->text;

        $readsForThree = count(DB::getQueryLog());

        $this->assertStringContainsString('> Which port?', $text);
        $this->assertStringContainsString("```\nIt is 8080.\n```", $text);
        $this->assertSame($readsForOne, $readsForThree);
    }

    /**
     * The text an agent on the driver reads of a message sent to it with a file, and that file.
     *
     * @param  class-string  $driver
     * @return array{string, UploadContract}
     */
    private function textOfMessageWithFile(string $driver): array
    {
        Storage::fake('uploads');
        Queue::fake([ReplyToMessage::class]);

        $actors = $this->domain(ActorsApi::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->dispatch(
            new CreateAgentCommand(
                $agentActor->actorId(),
                $this->accountId(),
                CreateAgentData::new(driver: $driver, model: 'haiku', effort: 'low', name: 'Ada'),
            ),
        );

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$this->actor(), $agentActor]);
        $file = UploadedFile::fake()->create('plan.pdf', 2, 'application/pdf');

        $message = $inboxes->send($inbox->id, body: 'Read this.', files: [$file]);

        $here = MessageFilters::inInbox($inbox->id)->withQuoteAndFiles();
        $upload = $inboxes->findMessage($message->id, $here)->get()->attachedUploads()->sole();

        return [
            $this->app->make(MessageTextWriter::class)->textsOf($inbox->id, [$message->id], $agentActor)->text,
            $upload,
        ];
    }
}
