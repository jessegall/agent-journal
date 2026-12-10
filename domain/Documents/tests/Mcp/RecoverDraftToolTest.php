<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Projects\Dtos\ProjectOwner;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\RecoverDraft\RecoverDraftCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Dtos\RetainedDraftAddress;
use Domain\Documents\Dtos\SectionEdit;
use Domain\Documents\Mcp\Tools\RecoverDraftTool;
use Domain\Documents\Models\RetainedDraft;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A parent agent recovers a draft kept when its subagent ended, into a draft of its own.
 */
#[TestsMcpTool(RecoverDraftTool::class)]
final class RecoverDraftToolTest extends McpToolEntryTestCase
{
    /**
     * A table without its line of dashes, which a draft cannot be saved with, so ending the session keeps it.
     */
    private const string INVALID_TABLE = "| Missing | Dashes |\n| A | B |";

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Writer');
        $journal->subagent('Writer', 'Editor', profile: 'writing-subagent');

        $creation = new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", ProjectOwner::GLOBAL_KEY);
        $document = $journal->runAs('Editor', $creation)->get();
        $opened = $journal->runAs('Editor', new OpenDocumentCommand($document->id, 1))->get();
        $target = new DraftTarget($document->id, $opened->token, $opened->version);
        $journal->runAs('Editor', new EditDocumentCommand($target, new SectionEdit('1', self::INVALID_TABLE)));
        $journal->asOwner(new StopAgentCommand($journal->agentCalled('Editor')->id));
        $retained = RetainedDraft::query()->sole();

        return ToolCall::by($start)
            ->arguments([
                'document_id' => $document->id,
                'draft_id' => $retained->id,
                'expected_revision' => 1,
                'request_key' => 'documents-1',
            ])
            ->reply(RecoverDraftCommand::class, $opened)
            ->expects(RecoverDraftCommand::class, [
                'draft' => new RetainedDraftAddress($document->id, $retained->id),
                'expectedRevision' => 1,
            ]);
    }
}
