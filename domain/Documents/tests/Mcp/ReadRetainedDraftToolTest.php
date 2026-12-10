<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Agents\Commands\StopAgent\StopAgentCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Dtos\SectionEdit;
use Domain\Documents\Mcp\Tools\ReadRetainedDraftTool;
use Domain\Documents\Models\RetainedDraft;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A parent agent reads the draft its subagent's session left broken when it closed, which the journal kept.
 */
#[TestsMcpTool(ReadRetainedDraftTool::class)]
final class ReadRetainedDraftToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $journal->owner()->agent('Lead writer')->subagent(
            'Lead writer',
            'Document editor',
            profile: 'writing-subagent',
        );
        $session = $journal->sessionOf('Document editor');
        $subagent = $journal->agentCalled('Document editor');

        $journal->actAsAgentIds($subagent->id, $session->id);

        $owner = TestProjectFactory::ownerOf($subagent);
        $document = $journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", $owner->key()),
        )->get();

        $opened = $journal->run(new OpenDocumentCommand($document->id, 1))->get();

        $journal->run(
            new EditDocumentCommand(
                new DraftTarget($document->id, $opened->token, $opened->version),
                new SectionEdit('1', "| Missing | Dashes |\n| A | B |"),
            ),
        );

        $journal->asOwner(new StopAgentCommand($subagent->id));
        $this->assertTrue($session->refresh()->hasEnded());

        $kept = RetainedDraft::query()->sole();

        return ToolCall::by('Lead writer')->arguments(['document_id' => $kept->document_id, 'draft_id' => $kept->id]);
    }

    public function test_an_unrelated_agent_cannot_read_the_retained_draft(): void
    {
        $call = $this->arrange($this->journal);
        $unrelated = $this->journal->signedStart('Other writer');
        $response = $this->journal->mcpTool($unrelated, 'retained_drafts_read', $call->arguments);

        $this->assertTrue($response->json('result.isError'));
    }
}
