<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Marks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Enums\MarkStep;
use Domain\Chat\Exceptions\ChatMarkRefused;
use Domain\Chat\Listeners\MarkSessionStart;
use Domain\Chat\Listeners\MarkTurnDone;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Chat\Tests\Support\OpensMarks;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolMarkReader::class)]
final class MarkRegistryTest extends EngineTestCase
{
    use OpensMarks;
    use SeedsInbox;
    use SeedsToolCalls;

    private Actor $user;

    private string $chatId;

    private RunOrigin $origin;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->actor();
        $this->chatId = $this->openInbox('Talk', [$this->user])->id;

        $runId = $this->startChatRun($this->user, $this->chatId);

        $this->origin = new RunOrigin($runId, $this->user->actorId(), InboxSubject::of($this->chatId));
    }

    public function test_one_occurrence_written_twice_stands_once_with_its_first_time_and_content(): void
    {
        $first = $this->writeStart('First reply');
        $again = $this->writeStart('First reply');

        $this->assertSame($first->id, $again->id);
        $this->assertSame(1, ChatMark::query()->inInbox($this->chatId)->count());
    }

    public function test_a_source_that_does_not_match_its_action_is_refused(): void
    {
        $source = new MarkSource(
            $this->origin,
            MarkTurnDone::class,
            ToolMarkReader::START,
            MarkStep::Lifecycle,
            'hook-1',
        );

        $this->assertThrows(
            fn () => $this->app->make(ToolMarkReader::class)->commandOf($source, ToolMarkReader::START, new MarkContent()),
            ChatMarkRefused::class,
        );
    }

    #[WritesRecords('content that was damaged')]
    public function test_damaged_content_opens_as_the_summary_alone_and_never_as_empty(): void
    {
        $mark = $this->writeStart('A reply');

        DB::table('chat_marks')->where('id', $mark->id)->update(['snapshot' => 'damaged']);

        $dialog = $this->dialogOf(ChatMark::query()->findOrFail($mark->id));

        $this->assertTrue($dialog->content->isEmpty());
        $this->assertSame(__('chat.mark_dialog.unavailable'), $dialog->facts[0]->value);
    }

    public function test_a_mark_from_before_marks_kept_their_source_opens_with_its_public_facts(): void
    {
        $data = CreateChatMarkData::new(ChatMarkType::Using, 'Bash');

        $written = $this->dispatch(new CreateChatMarkCommand($this->chatId, $data));

        $dialog = $this->dialogOf(ChatMark::query()->findOrFail($written->id));

        $this->assertTrue($dialog->content->isEmpty());
        $this->assertSame([], $dialog->facts);
    }

    /**
     * Writes the start of the run's hook call hook-1 with the reply, through the registry; gives the mark.
     */
    private function writeStart(string $reply): ChatMark
    {
        $source = new MarkSource(
            $this->origin,
            MarkSessionStart::class,
            ToolMarkReader::START,
            MarkStep::Lifecycle,
            'hook-1',
        );

        $payload = [
            'hook' => $reply,
            'file' => null,
            'unavailable' => false,
        ];

        $command = $this->app->make(ToolMarkReader::class)
            ->commandOf($source, ToolMarkReader::START, new MarkContent($payload))
            ->get();

        $written = $this->app->make(CommandBus::class)->dispatch($command)->get();

        return ChatMark::query()->findOrFail($written->id);
    }
}
