<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Upload;
use Illuminate\Http\UploadedFile;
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
            'inbox' => strtoupper($upload->inbox_id),
            'id' => strtoupper($upload->id),
        ]);

        $this->assertStringContainsString($heading, $text);
    }

    /**
     * The text an agent on the driver reads of a message sent to it with a file, and that file.
     *
     * @param  class-string  $driver
     * @return array{string, Upload}
     */
    private function textOfMessageWithFile(string $driver): array
    {
        Storage::fake('uploads');
        Queue::fake([ReplyToMessage::class]);

        $actors = $this->domain(ActorsApi::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create($agentActor, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => $driver,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(CreateInboxData::from(['label' => 'Team']), [$this->actor(), $agentActor]);
        $file = UploadedFile::fake()->create('plan.pdf', 2, 'application/pdf');

        $message = $inboxes->createMessage($inbox->id, CreateMessageData::from([
            'body' => 'Read this.',
            'files' => [
                $file,
            ],
        ]));

        $messages = $inboxes->messagesOf($inbox->id, [$message->id]);
        $upload = $inboxes->uploadsOfMessage($inbox->id, $message->id)->firstOrFail();

        return [
            $this->app->make(MessageTextWriter::class)->textsOf($messages, $agentActor),
            $upload,
        ];
    }
}
