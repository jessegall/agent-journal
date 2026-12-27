<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Mcp;

use App\Http\Enums\DialogDraftStatus;
use App\Mcp\JournalServer;
use Domain\Autofill\Exceptions\DraftRefused;
use Domain\Autofill\Mcp\Tools\UpdateDraftTool;
use Domain\Autofill\Models\Draft;
use Domain\Autofill\Tests\Support\SeedsDrafts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateDraftTool::class)]
final class UpdateDraftToolTest extends EngineTestCase
{
    use SeedsDrafts;

    public function test_the_agent_fills_a_form_that_waits_in_its_chat(): void
    {
        $actor = $this->actor();
        $draft = $this->waitingDraft();

        $this->workInRun($actor, $draft->inboxId->get());

        JournalServer::tool(UpdateDraftTool::class, [
            'draft' => $draft->id,
            'values' => ['title' => 'Fix it'],
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('drafts', [
            'id' => $draft->id,
            'status' => DialogDraftStatus::Filled,
        ]);
    }

    public function test_a_form_of_another_chat_and_a_field_it_lacks_are_refused(): void
    {
        $actor = $this->actor();
        $draft = $this->waitingDraft();
        $elsewhere = $this->draftOfAnother();

        $this->workInRun($actor, $draft->inboxId->get());

        JournalServer::tool(UpdateDraftTool::class, [
            'draft' => $elsewhere->id,
            'values' => ['title' => 'Fix it'],
        ])->assertHasErrors();

        JournalServer::tool(UpdateDraftTool::class, [
            'draft' => $draft->id,
            'values' => ['colour' => 'red'],
        ])->assertHasErrors();

        $this->assertDatabaseMissing('drafts', ['status' => DialogDraftStatus::Filled]);
    }

    public function test_a_missing_a_settled_and_a_form_of_another_chat_get_the_same_answer_and_a_filled_one_its_state_alone(): void
    {
        $actor = $this->actor();
        $draft = $this->waitingDraft();
        $elsewhere = $this->draftOfAnother();

        $this->workInRun($actor, $draft->inboxId->get());

        JournalServer::tool(UpdateDraftTool::class, [
            'draft' => $draft->id,
            'values' => ['title' => 'Fix it'],
        ])
            ->assertSee(
                json_encode([
                    'id' => $draft->id,
                    'status' => DialogDraftStatus::Filled->value,
                ], JSON_THROW_ON_ERROR),
            )
            ->assertDontSee('Fix it');

        foreach ([$draft->id, $elsewhere->id, '01JZZZZZZZZZZZZZZZZZZZZZZZ'] as $draftId) {
            JournalServer::tool(UpdateDraftTool::class, [
                'draft' => $draftId,
                'values' => ['title' => 'Other'],
            ])
                ->assertHasErrors([DraftRefused::notWaitingHere()->getMessage()]);
        }

        $this->assertSame(DialogDraftStatus::Waiting, Draft::query()->findOrFail($elsewhere->id)->status);
    }
}
