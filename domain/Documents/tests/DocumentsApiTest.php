<?php

declare(strict_types=1);

namespace Domain\Documents\Tests;

use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Http\Support\RecordNumberWriter;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Contracts;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\DocumentFilters;
use Domain\Documents\DocumentsApi;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Other domains look documents up through the door of the documents.
 */
#[TestSubject(DocumentsApi::class)]
final class DocumentsApiTest extends EngineTestCase
{
    public function test_a_find_gives_the_text_only_when_it_asks_for_it(): void
    {
        $this->actor();
        $data = CreateDocumentData::new(title: 'Opening hours', body: "# Days\n\nOpen on Sunday.");
        $document = $this->dispatch(new CreateDocumentCommand($data));
        $api = $this->domain(Contracts\DocumentsApi::class);
        $numbers = $this->app->make(RecordNumberWriter::class);

        $reading = $api->findFirst(DocumentFilters::all()->withText()->only($document->id))->get()->reading($numbers);

        $this->assertStringContainsString('Open on Sunday.', $reading->bodyHtml);
        $this->assertSame('Days', $reading->outline->entries[0]->text);

        $this->expectException(RelationNotSelected::class);

        $api->findOrFailById($document->id)->reading($numbers);
    }

    public function test_a_document_without_text_reads_without_a_body(): void
    {
        $this->actor();
        $document = $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: 'Empty')));
        $api = $this->domain(Contracts\DocumentsApi::class);

        $found = $api->findFirst(DocumentFilters::all()->withText()->only($document->id))->get();

        $this->assertTrue($found->reading($this->app->make(RecordNumberWriter::class))->bodyMarkdown->isEmpty());
    }

    public function test_the_reports_can_be_left_out_and_the_newest_comes_first(): void
    {
        $this->actor();
        $first = $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: 'First')));
        $report = $this->dispatch(new HandInReportCommand(HandInReportData::new('Report', 'Short.', 'Long.')));
        $second = $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: 'Second')));
        $api = $this->domain(Contracts\DocumentsApi::class);

        $all = $api->findMany(DocumentFilters::all()->limit(10))->keys()->all();
        $written = $api->findMany(DocumentFilters::all()->withoutReports()->limit(10))->keys()->all();

        $this->assertSame([$second->id, $report->id, $first->id], $all);
        $this->assertSame([$second->id, $first->id], $written);
    }

    public function test_the_draft_of_somebody_else_is_not_found(): void
    {
        $this->actor();
        $draft = $this->dispatch(new DraftDocumentCommand());
        $api = $this->domain(Contracts\DocumentsApi::class);

        $this->assertTrue($api->findById($draft->id)->isDefined());

        $this->actor();

        $this->assertTrue($api->findById($draft->id)->isEmpty());
        $this->assertFalse($api->exists(DocumentFilters::all()->only($draft->id)));
    }
}
