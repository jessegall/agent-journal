<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Mcp\Tools\ReadDocumentTool;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * An agent reads a document.
 */
#[TestsMcpTool(ReadDocumentTool::class)]
final class ReadDocumentToolTest extends McpToolEntryTestCase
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

        return ToolCall::by($start)->arguments(['doc_id' => $document->number]);
    }
}
