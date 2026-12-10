<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Machinery;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Support\DocumentSummaryProvider;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A document asked for by its id is summed up from its current revision, which the read loads with it.
 */
#[TestsMachinery(DocumentSummaryProvider::class)]
final class DocumentSummaryProviderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_document_read_by_its_id_is_summed_up_from_its_current_revision(): void
    {
        $this->journal->owner();

        $document = $this->journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id),
        )->get();

        $summary = $this->app->make(DocumentSummaryProvider::class)->requireReadable($document->id);

        $this->assertSame([$document->id, 'Design'], [$summary->id, $summary->title]);
    }
}
