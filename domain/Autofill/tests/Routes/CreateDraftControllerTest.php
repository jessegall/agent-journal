<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Routes;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\Commands\CreateLocalAccount\CreateLocalAccountCommand;
use App\Engine\Drivers\Accounts\Data\CreateLocalAccountData;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\DialogDraftStatus;
use Domain\Autofill\Http\Controllers\CreateDraftController;
use Domain\Autofill\Models\Draft;
use Domain\Autofill\Tests\Support\SeedsDrafts;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;

#[Tests(CreateDraftController::class)]
final class CreateDraftControllerTest extends EngineTestCase
{
    use SeedsDrafts;

    public function test_a_sentence_creates_a_draft_that_is_refused_without_an_account(): void
    {
        $this->actor();

        $response = $this->from('/tasks')->post('/drafts', [
            'dialog' => 'tasks.create',
            'sentence' => 'Fix the login page by Friday',
            'fields' => [
                [
                    'name' => 'title',
                    'label' => 'Title',
                ],
            ],
        ]);

        $draft = Draft::query()->firstOrFail();

        $response->assertRedirect("/tasks?draft={$draft->id}");
        $this->assertSame(DialogDraftStatus::Refused, $draft->status);
        $this->assertTrue($draft->refusal->isDefined());
    }

    public function test_a_terminals_local_account_is_not_used_to_start_a_drafter(): void
    {
        $this->actor();

        $data = CreateLocalAccountData::fromClaudeAccountProvider(new ClaudeAccountProvider());

        $this->dispatch(new CreateLocalAccountCommand('01JAAAAAAAAAAAAAAAAAAAAAAB', $data));

        $this->from('/tasks')->post('/drafts', self::draftInput());

        $this->assertSame(DialogDraftStatus::Refused, Draft::query()->firstOrFail()->status);
    }

    public function test_a_draft_is_not_written_to_a_chat_that_is_gone(): void
    {
        $actor = $this->actor();
        $chatId = $this->chatIdOf($actor);

        $this->draftIn($chatId);
        $this->dispatch(new DeleteInboxCommand($chatId));

        $this->from('/tasks')->post('/drafts', self::draftInput());

        $this->assertSame(DialogDraftStatus::Refused, Draft::query()->newestFirst()->firstOrFail()->status);
    }

    public function test_a_draft_goes_on_in_the_chat_the_member_is_still_in_without_any_account(): void
    {
        $actor = $this->actor();
        $chatId = $this->chatIdOf($actor);
        $first = $this->draftIn($chatId);

        $this->from('/tasks')->post('/drafts', self::draftInput());

        $newest = Draft::query()->newestFirst()->firstOrFail();

        $this->assertNotSame($first->id, $newest->id);
        $this->assertSame($chatId, $newest->inbox_id->get());
    }

    /**
     * What the form sends to draft its fields from a sentence.
     *
     * @return array<string, mixed>
     */
    private static function draftInput(): array
    {
        return [
            'dialog' => 'tasks.create',
            'sentence' => 'Fix the login page by Friday',
            'fields' => [
                [
                    'name' => 'title',
                    'label' => 'Title',
                ],
            ],
        ];
    }
}
