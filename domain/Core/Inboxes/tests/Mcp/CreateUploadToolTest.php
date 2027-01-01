<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Tests\Mcp;

use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Engine\Drivers\Contracts\ToolIndex;
use App\Mcp\JournalServer;
use Domain\Core\Inboxes\Mcp\Tools\CreateUploadTool;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateUploadTool::class)]
final class CreateUploadToolTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_it_answers_with_the_command_that_sends_the_file(): void
    {
        $chat = $this->openInbox('Team', [$this->actor()]);

        JournalServer::tool(CreateUploadTool::class, ['inbox' => $chat->id])
            ->assertHasNoErrors()
            ->assertSee("/uploads/send/{$chat->id}/");
    }

    public function test_what_it_answers_is_not_kept_with_the_steps_of_the_agent(): void
    {
        $tools = $this->app->make(ToolIndex::class)->namesWith(SensitiveTool::class);

        $this->assertContains('uploads_create', $tools);
    }

    public function test_an_inbox_that_is_not_there_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(CreateUploadTool::class, ['inbox' => '01missing'])->assertHasErrors();
    }
}
