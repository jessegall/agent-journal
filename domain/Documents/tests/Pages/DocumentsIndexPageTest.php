<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\DialogReferenceData;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Http\Pages\DocumentsIndexPage;
use Domain\Documents\Resources\DocumentResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(DocumentsIndexPage::class)]
final class DocumentsIndexPageTest extends EngineTestCase
{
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
            ->where('frame.actions.primary.dialog.key', DialogReferenceData::to(CreateDocumentCommand::class)->key)
            ->where('frame.forms.0.url', ReaderActionAddress::withoutRecord(CreateDocumentCommand::class))
            ->where('frame.menu.key', 'page')
            ->where(
                'frame.menu.groups.0.items.0.action.page.dialog.key',
                DialogReferenceData::to(CreateDocumentCommand::class)->key,
            )
            ->where('frame.menu.forms.0.dialog.key', DialogReferenceData::to(CreateDocumentCommand::class)->key));
    }
}
