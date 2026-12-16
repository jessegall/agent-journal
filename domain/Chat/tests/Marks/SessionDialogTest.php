<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Marks;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Enums\ChatMarkType;
use Domain\Chat\Marks\SessionDialog;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Override;
use PhpOption\None;

#[Tests(SessionDialog::class)]
final class SessionDialogTest extends EngineTestCase
{
    private const string HOOK = "Line one\n\n  Line one\n";

    private Actor $viewer;

    private string $chatId;

    private string $secondChatId;

    private ChatMark $mark;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->viewer = $this->actor();

        $agent = $this->newActor();
        $inboxes = $this->domain(InboxesApi::class);

        $members = [
            $this->viewer,
            $agent,
        ];

        $this->chatId = $inboxes->create(CreateInboxData::from(['label' => 'Talk']), $members)->id;
        $this->secondChatId = $inboxes->create(CreateInboxData::from(['label' => 'Other']), [$agent])->id;

        $data = CreateChatMarkData::from(['type' => ChatMarkType::Working, 'subject' => 'Starting']);
        $command = new CreateChatMarkCommand($this->chatId, $data, None::create());

        $written = $this->asActor($agent, fn () => $this->dispatch($command));

        $this->mark = ChatMark::query()->findOrFail($written->id);
    }

    public function test_a_member_of_every_chat_a_line_came_from_reads_the_exact_reply(): void
    {
        $dialog = $this->read(['subjects' => [InboxSubject::of($this->chatId)]]);

        $this->assertSame(self::HOOK, $dialog->content->get()->hook);
    }

    public function test_a_reader_who_is_no_member_of_a_chat_a_line_came_from_sees_nothing_until_added(): void
    {
        $payload = ['subjects' => [
            InboxSubject::of($this->chatId),
            InboxSubject::of($this->secondChatId),
        ]];

        $this->assertTrue($this->read($payload)->content->isEmpty());

        $this->domain(InboxesApi::class)->addMember($this->secondChatId, $this->viewer);

        $this->assertTrue($this->read($payload)->content->isDefined());
    }

    public function test_a_private_or_unknown_source_and_a_damaged_payload_show_only_the_summary(): void
    {
        $this->assertTrue($this->read(['actorOnly' => true])->content->isEmpty());
        $this->assertTrue($this->read(['unavailable' => true])->content->isEmpty());
        $this->assertTrue($this->read(['hook' => 42])->content->isEmpty());
    }

    /**
     * What the start's mark opens for the viewer, its payload with these values changed.
     *
     * @param  array<string, mixed>  $changes
     * @return MarkDialogData
     */
    private function read(array $changes): MarkDialogData
    {
        $payload = [
            'hook' => self::HOOK,
            'file' => null,
            'subjects' => [],
            'actorOnly' => false,
            'unavailable' => false,
            ...$changes,
        ];

        return $this->app->make(SessionDialog::class)->read($this->mark, $this->viewer, $payload);
    }
}
