<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Marks;

use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Marks\SessionDialog;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SessionDialog::class)]
final class SessionDialogTest extends EngineTestCase
{
    use SeedsInbox;

    private const string HOOK = "Line one\n\n  Line one\n";

    private ChatMark $mark;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $agent = $this->newActor();
        $inboxId = $this->openInbox('Talk', [$agent])->id;

        $data = CreateChatMarkData::new(ChatMarkType::Working, 'Starting');

        $command = new CreateChatMarkCommand($inboxId, $data);

        $written = $this->asActor($agent, fn () => $this->dispatch($command));

        $this->mark = ChatMark::query()->findOrFail($written->id);
    }

    public function test_anyone_reads_the_exact_reply(): void
    {
        $dialog = $this->read([]);

        $this->assertSame(self::HOOK, $dialog->content->get()->hook->get());
    }

    public function test_a_mark_from_when_it_also_held_an_instruction_file_shows_the_reply_alone(): void
    {
        $content = $this->read(['file' => 'The skill the agent read later', 'unavailable' => false])->content->get();

        $this->assertSame(['hook' => self::HOOK], $content->toArray());
    }

    public function test_a_damaged_payload_shows_only_the_summary(): void
    {
        $this->assertTrue($this->read(['hook' => 42])->content->isEmpty());
    }

    /**
     * What the start's mark opens, its payload with these values changed.
     *
     * @param  array<string, mixed>  $changes
     * @return MarkDialogData
     */
    private function read(array $changes): MarkDialogData
    {
        return $this->app->make(SessionDialog::class)->read($this->mark->asResource(), [
            'hook' => self::HOOK,
            ...$changes,
        ]);
    }
}
