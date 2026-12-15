<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Mcp;

use App\Engine\Projects\Enums\FolderMode;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Mcp\Tools\CreateProjectCheckoutTool;
use Domain\Projects\Tests\Support\SeedsStorage;

#[ToolTest(CreateProjectCheckoutTool::class)]
final class CreateProjectCheckoutToolTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_the_agent_gets_a_separate_copy_being_prepared(): void
    {
        $this->actor();

        $project = $this->readyProject();

        JournalServer::tool(CreateProjectCheckoutTool::class, [
            'project' => $project->id,
            'mode' => FolderMode::SeparateCopy->value,
        ])->assertHasNoErrors();

        $checkout = $project->allCheckouts()->sole();

        $this->assertSame(FolderMode::SeparateCopy, $checkout->mode);
        $this->assertSame(ProjectCheckoutStatus::Preparing, $checkout->status);
    }

    public function test_the_agent_gets_the_refusal_in_the_same_words(): void
    {
        $this->actor();

        $this->agentsDocker();

        $project = $this->projectIn('');

        JournalServer::tool(CreateProjectCheckoutTool::class, [
            'project' => $project->id,
            'mode' => FolderMode::ProjectFolder->value,
        ])->assertHasErrors([ProjectRefused::sourceUnreachable()->getMessage()]);
    }
}
