<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Uploads\UploadMountResolver;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\UploadResource;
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
            'inbox' => strtoupper($upload->inboxId),
            'id' => strtoupper($upload->id),
        ]);

        $this->assertStringContainsString($heading, $text);
    }

    public function test_messages_come_with_what_they_answer_and_their_files_read_at_once(): void
    {
        Storage::fake('uploads');

        $inboxes = $this->domain(InboxesApi::class);
        $reader = $this->newActor();
        $inbox = $inboxes->create(label: 'Team', members: [$this->actor(), $reader]);
        $question = $inboxes->createMessage($inbox->id, body: 'Which port?');

        $answer = $inboxes->createReply($inbox->id, new Some($question->id), 'The one in the file.', [
            UploadedFile::fake()->createWithContent('port.txt', 'It is 8080.'),
        ]);

        $messages = $inboxes->messagesOf($inbox->id, [$question->id, $answer->id]);
        $writer = $this->app->make(MessageTextWriter::class);

        DB::enableQueryLog();

        $writer->textsOf($inbox->id, [$messages[0]], $reader);

        $readsForOne = count(DB::getQueryLog());

        DB::flushQueryLog();

        $text = $writer->textsOf($inbox->id, [...$messages, $messages[1]], $reader);

        $readsForThree = count(DB::getQueryLog());

        $this->assertStringContainsString('> Which port?', $text);
        $this->assertStringContainsString("```\nIt is 8080.\n```", $text);
        $this->assertSame(1, $readsForOne);
        $this->assertSame(4, $readsForThree);
    }

    /**
     * The text an agent on the driver reads of a message sent to it with a file, and that file.
     *
     * @param  class-string  $driver
     * @return array{string, UploadResource}
     */
    private function textOfMessageWithFile(string $driver): array
    {
        Storage::fake('uploads');
        Queue::fake([ReplyToMessage::class]);

        $actors = $this->domain(ActorsApi::class);
        $agentActor = $actors->findOrFail($actors->create()->id);

        $this->domain(AgentsApi::class)->create(
            $agentActor,
            $this->accountId(),
            name: 'Ada',
            driver: $driver,
            model: 'haiku',
            effort: 'low',
        );

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$this->actor(), $agentActor]);
        $file = UploadedFile::fake()->create('plan.pdf', 2, 'application/pdf');

        $message = $inboxes->createMessage($inbox->id, body: 'Read this.', files: [
            $file,
        ]);

        $messages = $inboxes->messagesOf($inbox->id, [$message->id]);
        $upload = $messages[0]->uploads->sole();

        return [
            $this->app->make(MessageTextWriter::class)->textsOf($inbox->id, $messages, $agentActor),
            $upload,
        ];
    }
}
