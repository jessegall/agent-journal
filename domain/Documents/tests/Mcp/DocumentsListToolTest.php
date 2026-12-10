<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Mcp\Tools\DocumentsListTool;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * An agent lists the published documents a page at a time, and the continuation a full page gives reads the next.
 */
#[TestsMcpTool(DocumentsListTool::class)]
final class DocumentsListToolTest extends McpToolEntryTestCase
{
    /**
     * One more document than a page of the list holds.
     */
    private const int MORE_THAN_A_PAGE = 9;

    public function test_the_continuation_of_a_full_page_reads_the_next_page(): void
    {
        $start = $this->journal->owner()->signedStart('Writer');

        for ($number = 1; $number <= self::MORE_THAN_A_PAGE; $number++) {
            $title = "Design {$number}";
            $create = new CreateDocumentCommand($title, 'The plan.', "# Design\nText.", TestProjectFactory::local()->id);
            $this->journal->runAs('Writer', $create);
        }

        $first = $this->journal->mcpTool($start, 'documents_list')->json('result.structuredContent');
        $continuation = $first['next_actions'][0]['arguments']['continuation'];
        $second = $this->journal->mcpTool($start, 'documents_list', ['continuation' => $continuation])
            ->json('result.structuredContent');

        $this->assertSame(
            [8, 1, 2],
            [count($first['cards']), count($second['cards']), $second['page']],
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Agent'));
    }
}
