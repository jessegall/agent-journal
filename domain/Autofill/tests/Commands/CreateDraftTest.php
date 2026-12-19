<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Events\DraftCreated;
use Domain\Autofill\Models\Draft;
use Domain\Autofill\Tests\Support\SeedsDrafts;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateDraftCommand::class)]
final class CreateDraftTest extends EngineTestCase
{
    use SeedsDrafts;

    private const string SENTENCE = 'Fix the login page by Friday';

    public function test_the_first_draft_waits_in_a_new_chat_of_the_drafter(): void
    {
        $this->actor();

        $this->recordEvents();

        $draft = $this->waitingDraft();

        $this->assertSame(DialogDraftStatus::Waiting, $draft->status);
        $this->assertTrue($draft->inboxId->isDefined());
        $this->assertSame(['title', 'brief'], Draft::query()->findOrFail($draft->id)->fieldNames());
        $this->assertRaised(DraftCreated::class, fn (DraftCreated $event) => $event->draftId === $draft->id);
    }

    public function test_the_next_draft_goes_on_in_the_same_chat_and_another_actor_gets_one_of_their_own(): void
    {
        $this->actor();

        $first = $this->waitingDraft();
        $next = $this->waitingDraft();

        $this->assertSame($first->inboxId->get(), $next->inboxId->get());
        $this->assertNotSame($first->inboxId->get(), $this->draftOfAnother()->inboxId->get());
    }

    public function test_a_draft_after_the_chat_was_deleted_waits_in_a_new_one(): void
    {
        $this->actor();

        $first = $this->waitingDraft();

        $this->dispatch(new DeleteInboxCommand($first->inboxId->get()));

        $next = $this->waitingDraft();

        $this->assertSame(DialogDraftStatus::Waiting, $next->status);
        $this->assertNotSame($first->inboxId->get(), $next->inboxId->get());
    }

    public function test_a_draft_with_no_chat_and_no_account_is_refused(): void
    {
        $this->recordEvents();

        $this->actor();

        $draft = $this->dispatch(new CreateDraftCommand(self::data(self::SENTENCE)));

        $this->assertSame(DialogDraftStatus::Refused, $draft->status);
        $this->assertTrue($draft->refusal->isDefined());
    }

    public function test_an_empty_sentence_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(
            fn () => $this->dispatch(new CreateDraftCommand(self::data('  '))),
            ValidationException::class,
        );

        $this->assertDatabaseCount('drafts', 0);
    }

    private static function data(string $sentence): CreateDraftData
    {
        return CreateDraftData::new('tasks.create', [
            [
                'name' => 'title',
                'label' => 'Title',
            ],
            [
                'name' => 'brief',
                'label' => 'Brief',
            ],
        ], $sentence);
    }
}
