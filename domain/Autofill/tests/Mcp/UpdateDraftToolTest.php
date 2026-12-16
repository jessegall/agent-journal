<?php

declare(strict_types=1);

namespace Domain\Autofill\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Enums\DialogDraftStatus;
use App\Mcp\JournalServer;
use Domain\Autofill\Mcp\Tools\UpdateDraftTool;
use Domain\Autofill\Tests\Support\SeedsDrafts;
use Domain\Core\Agents\Turns\InboxSubject;

#[ToolTest(UpdateDraftTool::class)]
final class UpdateDraftToolTest extends EngineTestCase
{
    use SeedsDrafts;

    public function test_the_agent_fills_a_form_that_waits_in_its_chat(): void
    {
        $actor = $this->actor();
        $chatId = $this->chatIdOf($actor);
        $draft = $this->draftIn($chatId);

        $this->workInRun($actor, InboxSubject::of($chatId));

        JournalServer::tool(UpdateDraftTool::class, [
            'draft' => $draft->id,
            'values' => [
                'title' => 'Fix it',
            ],
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('drafts', ['id' => $draft->id, 'status' => DialogDraftStatus::Filled]);
    }

    public function test_a_form_of_another_chat_and_a_field_it_lacks_are_refused(): void
    {
        $actor = $this->actor();
        $chatId = $this->chatIdOf($actor);
        $draft = $this->draftIn($chatId);
        $elsewhere = $this->draftIn($this->chatIdOf($actor));

        $this->workInRun($actor, InboxSubject::of($chatId));

        JournalServer::tool(UpdateDraftTool::class, [
            'draft' => $elsewhere->id,
            'values' => [
                'title' => 'Fix it',
            ],
        ])->assertHasErrors();

        JournalServer::tool(UpdateDraftTool::class, [
            'draft' => $draft->id,
            'values' => [
                'colour' => 'red',
            ],
        ])->assertHasErrors();

        $this->assertDatabaseMissing('drafts', ['status' => DialogDraftStatus::Filled]);
    }
}
