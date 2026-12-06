<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Sessions\Events\SessionClosed;
use App\States\StackTransaction;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Listeners\CloseEndedSessionDraft;
use Domain\Documents\Mcp\Tools\ReadRetainedDraftTool;
use Domain\Documents\Models\RetainedDraft;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjects;

/**
 * A parent agent reads the draft its subagent's session left broken when it closed, which the journal kept.
 */
#[TestsMcpTool(ReadRetainedDraftTool::class)]
final class ReadRetainedDraftToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $editor = $journal->owner()->signedStart('Document editor', 'writing-subagent');
        $session = $editor->session;
        $subagent = $journal->agentCalled('Document editor');

        $journal->actAsAgentIds($subagent->id, $session->id);

        $document = $journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjects::local()->id),
        );

        $opened = $journal->run(new OpenDocumentCommand($document->id, 1));

        $journal->run(new EditDocumentCommand(
            new DraftTarget($document->id, $opened->token, $opened->version),
            '1',
            "| Missing | Dashes |\n| A | B |",
        ));

        $this->app->make(StackTransaction::class)->run(
            fn () => $this->app->make(CloseEndedSessionDraft::class)->handle(
                new SessionClosed($subagent->id, $session->id),
            ),
        );

        return ToolCall::by($editor)->arguments(['draft_id' => RetainedDraft::query()->sole()->id]);
    }
}
