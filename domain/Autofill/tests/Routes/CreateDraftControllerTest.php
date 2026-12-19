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

#[Tests(CreateDraftController::class)]
final class CreateDraftControllerTest extends EngineTestCase
{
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
