<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Commands\CreateDraft\CreateDraftCommand;
use Domain\Autofill\Data\CreateDraftData;
use Domain\Autofill\Events\DraftCreated;
use Domain\Autofill\Models\Draft;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Validation\ValidationException;
use PhpOption\None;
use PhpOption\Some;

#[CommandTest(CreateDraftCommand::class)]
final class CreateDraftTest extends EngineTestCase
{
    private const string SENTENCE = 'Fix the login page by Friday';

    public function test_a_draft_waits_for_its_agent(): void
    {
        $actor = $this->actor();

        $this->recordEvents();

        $draft = $this->dispatch(new CreateDraftCommand(self::data(self::SENTENCE), new Some($this->chatId($actor)), None::create()));

        $this->assertSame(DialogDraftStatus::Waiting, $draft->status);
        $this->assertSame(['title', 'brief'], Draft::query()->findOrFail($draft->id)->fieldNames());
        $this->assertRaised(DraftCreated::class, fn (DraftCreated $event) => $event->draftId === $draft->id);
    }

    public function test_a_draft_with_no_chat_and_no_account_is_refused(): void
    {
        $this->recordEvents();

        $this->actor();

        $draft = $this->dispatch(new CreateDraftCommand(self::data(self::SENTENCE), None::create(), None::create()));

        $this->assertSame(DialogDraftStatus::Refused, $draft->status);
        $this->assertTrue($draft->refusal->isDefined());
    }

    public function test_an_empty_sentence_is_refused(): void
    {
        $actor = $this->actor();
        $command = new CreateDraftCommand(self::data('  '), new Some($this->chatId($actor)), None::create());

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('drafts', 0);
    }

    private static function data(string $sentence): CreateDraftData
    {
        return CreateDraftData::from([
            'dialog' => 'tasks.create',
            'fields' => [
                [
                    'name' => 'title',
                    'label' => 'Title',
                ],
                [
                    'name' => 'brief',
                    'label' => 'Brief',
                ],
            ],
            'sentence' => $sentence,
        ]);
    }

    private function chatId(Actor $actor): string
    {
        $data = CreateInboxData::from(['label' => 'Drafter']);

        return $this->domain(InboxesApi::class)->create($data, [$actor])->id;
    }
}
