<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Dtos\SectionEdit;
use Domain\Documents\Mcp\Tools\EditDocumentTool;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * An agent replaces one section of its open draft.
 */
#[TestsMcpTool(EditDocumentTool::class)]
final class EditDocumentToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Writer');

        $document = $journal->runAs(
            'Writer',
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id),
        )->get();

        $opened = $journal->runAs('Writer', new OpenDocumentCommand((string) $document->number))->get();

        return ToolCall::by($start)
            ->arguments([
                'doc_id' => $document->number,
                'edit_id' => $opened->token,
                'expected_revision' => $opened->version,
                'section' => '1',
                'body' => 'New text.',
                'request_key' => 'documents-1',
            ])
            ->reply(EditDocumentCommand::class, $opened)
            ->expects(EditDocumentCommand::class, ['change' => new SectionEdit('1', 'New text.')]);
    }
}
