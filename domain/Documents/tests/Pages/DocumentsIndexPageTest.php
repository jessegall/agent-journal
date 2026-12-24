<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Http\Pages\DocumentsIndexPage;
use Domain\Documents\Resources\DocumentResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[PageTest(DocumentsIndexPage::class)]
final class DocumentsIndexPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_the_documents_show_newest_number_first(): void
    {
        $this->document();

        $newest = $this->document();

        $this->get('/documents')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Documents')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_the_list_reads_no_text_of_a_document(): void
    {
        $this->document();

        $queries = $this->queriesOn('documents', fn (): mixed => $this->get('/documents')->assertOk());
        $lists = array_filter($queries, static fn (string $query): bool => str_contains($query, 'order by "number"'));

        $this->assertNotEmpty($lists);

        foreach ($lists as $query) {
            $this->assertStringNotContainsString('*', $query);
            $this->assertStringNotContainsString('"body"', $query);
        }
    }

    public function test_the_start_panel_stays_out_of_a_page_with_a_document_open(): void
    {
        $document = $this->document();

        $this->get(route('documents.show', $document->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('landing', null));
    }

    private function document(): DocumentResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    title: 'Domain blueprint',
                    abstract: 'How every domain is built.',
                    body: '# Domain blueprint',
                ),
            ),
        );
    }

    public function test_the_page_and_its_empty_state_offer_its_new_action(): void
    {
        $this->actor();

        $this->get(route('documents.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.ways.0.line', __('documents.landing.way_line'))
            ->where('frame.actions.primary.href', ReaderActionAddress::withoutRecord(DraftDocumentCommand::class, ReaderActionAddress::QUIET))
            ->where('frame.forms', [])
            ->where('frame.menu.key', 'page'));
    }
}
