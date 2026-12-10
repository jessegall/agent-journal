<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use Domain\Documents\Commands\CloseDocument\CloseDocumentCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Mcp\Tools\CloseDocumentTool;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * An agent closes its open draft into the next revision.
 */
#[TestsMcpTool(CloseDocumentTool::class)]
final class CloseDocumentToolTest extends McpToolEntryTestCase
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
            ->arguments(['doc_id' => $document->number, 'edit_id' => $opened->token, 'request_key' => 'documents-1'])
            ->reply(CloseDocumentCommand::class, new CloseResult(2, true))
            ->expects(
                CloseDocumentCommand::class,
                ['draft' => new DraftTarget((string) $document->number, $opened->token)],
            );
    }
}
