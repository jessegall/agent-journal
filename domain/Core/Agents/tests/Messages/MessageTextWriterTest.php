<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Messages;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\UploadContract;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(MessageTextWriter::class)]
final class MessageTextWriterTest extends EngineTestCase
{
    public function test_an_agent_in_a_container_is_given_the_files_path_there(): void
    {
        [$text, $upload] = $this->textOfMessageWithFile(StreamJsonDriver::class);

        $path = $upload->containerPath();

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

    public function test_an_agent_that_gets_its_answer_of_another_agent_is_told_that_its_user_waits(): void
    {
        Queue::fake([ReplyToMessage::class]);

        $user = $this->actor();
        [$asker, $other] = [$this->agentNamed('Ada'), $this->agentNamed('Grace')];
        $inboxes = $this->domain(InboxesApi::class);
        $inboxes->create(label: 'Talk', members: [$user, $asker]);
        $shared = $inboxes->create(label: 'Tests', members: [$asker, $other]);
        $question = $this->asActor($asker, static fn () => $inboxes->send($shared->id, 'Do the tests pass?'));
        $questionId = new Some($question->id);
        $answer = $this->asActor($other, static fn () => $inboxes->send($shared->id, 'All of them.', $questionId));
        $line = __('agents.messages.text.for_your_user');
        $writer = $this->app->make(MessageTextWriter::class);

        $this->assertStringEndsWith($line, $writer->textsOf($shared->id, [$answer->id], $asker)->text);
        $this->assertStringNotContainsString($line, $writer->textsOf($shared->id, [$question->id], $other)->text);
    }

    public function test_a_message_of_the_journal_never_reads_as_one_of_the_agents_user(): void
    {
        $user = $this->actor();
        $reader = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Talk', members: [$user, $reader]);
        $ofUser = $inboxes->send($inbox->id, 'Go on.');
        $ofJournal = $this->current()->actingAsJournal(static fn () => $inboxes->send($inbox->id, 'A release is out.'));
        $writer = $this->app->make(MessageTextWriter::class);
        $userLabel = __('agents.messages.text.user', ['name' => 'Journal']);
        $journalLabel = __('agents.messages.text.journal', ['name' => 'Journal']);

        $text = $writer->textsOf($inbox->id, [$ofUser->id, $ofJournal->id], $reader)->text;

        $this->assertStringContainsString(__('agents.messages.text.user', ['name' => $user->name()]), $text);
        $this->assertStringContainsString("message={$ofJournal->id}, from={$journalLabel}]", $text);
        $this->assertStringNotContainsString($userLabel, $text);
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
            new Some($question->id),
            files: UploadedFile::fake()->createWithContent('port.txt', 'It is 8080.'),
        );

        $secondReply = $inboxes->send($inbox->id, 'Or the next one.', new Some($reply->id));
        $writer = $this->app->make(MessageTextWriter::class);

        DB::enableQueryLog();

        $writer->textsOf($inbox->id, [$reply->id], $reader);

        $readsForOne = count(DB::getQueryLog());

        DB::flushQueryLog();

        $text = $writer->textsOf($inbox->id, [$question->id, $reply->id, $secondReply->id], $reader)->text;

        $readsForThree = count(DB::getQueryLog());

        $this->assertStringContainsString("> In answer to message:{$question->id}: Which port?", $text);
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

        $agentActor = $this->agentNamed('Ada', $driver);

        $inboxes = $this->domain(InboxesApi::class);
        $inbox = $inboxes->create(label: 'Team', members: [$this->actor(), $agentActor]);
        $file = UploadedFile::fake()->create('plan.pdf', 2, 'application/pdf');

        $message = $inboxes->send($inbox->id, body: 'Read this.', files: [$file]);

        $filters = MessageFilters::inInbox($inbox->id)->withQuoteAndFiles();

        $upload = Option::fromValue($inboxes->findMessages($filters->only($message->id))->first())
            ->get()
            ->attachedUploads()
            ->sole();

        return [
            $this->app->make(MessageTextWriter::class)->textsOf($inbox->id, [$message->id], $agentActor)->text,
            $upload,
        ];
    }

    /**
     * @param  string  $name
     * @param  string  $driver
     * @return Actor
     */
    private function agentNamed(string $name, string $driver = StreamJsonDriver::class): Actor
    {
        return $this->dispatch(
            new CreateAgentCommand(
                $driver::worksInAgentContainer() ? $this->sharedAccountId() : $this->accountId(),
                CreateAgentData::new(driver: $driver, model: 'haiku', effort: 'low', name: $name),
            ),
        );
    }
}
