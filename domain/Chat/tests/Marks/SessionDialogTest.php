<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Marks;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Marks\SessionDialog;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Contracts\Inboxes;
use Override;

#[Tests(SessionDialog::class)]
final class SessionDialogTest extends EngineTestCase
{
    /**
     * The hook.
     */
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
        $inboxId = $this->domain(Inboxes::class)->create(label: 'Talk', members: [$agent])->id;

        $data = CreateChatMarkData::from([
            'type' => ChatMarkType::Working,
            'subject' => 'Starting',
        ]);

        $command = new CreateChatMarkCommand($inboxId, $data);

        $written = $this->asActor($agent, fn () => $this->dispatch($command));

        $this->mark = ChatMark::query()->findOrFail($written->id);
    }

    public function test_anyone_reads_the_exact_reply(): void
    {
        $dialog = $this->read([]);

        $this->assertSame(self::HOOK, $dialog->content->get()->hook->get());
    }

    public function test_a_start_that_could_not_be_read_and_a_damaged_payload_show_only_the_summary(): void
    {
        $this->assertTrue($this->read(['unavailable' => true])->content->isEmpty());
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
        return $this->app->make(SessionDialog::class)->read($this->mark, [
            'hook' => self::HOOK,
            'file' => null,
            'unavailable' => false,
            ...$changes,
        ]);
    }
}
