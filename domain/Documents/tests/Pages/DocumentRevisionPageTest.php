<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Http\Pages\DocumentRevisionPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(DocumentRevisionPage::class)]
final class DocumentRevisionPageTest extends EngineTestCase
{
    private const string FIRST_TEXT = 'First text.';

    private const string SECOND_TEXT = 'Second text.';

    public function test_a_revision_opens_from_the_history_with_its_own_text_number_and_who_saved_it(): void
    {
        $actor = $this->actor();
        $documents = $this->domain(DocumentsApi::class);

        $document = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(title: 'Plan', abstract: 'What we do next.', body: self::FIRST_TEXT),
            ),
        );

        $this->dispatch(new UpdateDocumentCommand($document->id, UpdateDocumentData::new(body: self::SECOND_TEXT)));

        $first = route('documents.revision', [
            'document' => $document->id,
            'revision' => 1,
        ]);

        $name = $this->app->make(ActorNameReader::class)->nameOf($actor->actorId());

        $this->get(route('documents.show', $document->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.factSections.0.lines.1.href', $first)
            ->where('reader.bodyHtml', str_contains(?, self::SECOND_TEXT)));

        $this->get($first)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.bodyHtml', str_contains(?, self::FIRST_TEXT))
            ->where('reader.meta', __('documents.revision.reader.meta', [
                'document' => $document->number,
                'revision' => 1,
            ]))
            ->where('reader.fields.0.value', $name)
            ->where('reader.sections.0.lines.0.href', route('documents.show', $document->id)));
    }

    public function test_a_revision_the_document_does_not_have_is_not_found(): void
    {
        $this->actor();

        $document = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(title: 'Plan', abstract: 'What we do next.', body: self::FIRST_TEXT),
            ),
        );

        $this->withExceptionHandling()->get(route('documents.revision', [
            'document' => $document->id,
            'revision' => 9,
        ]))
            ->assertNotFound();
    }
}
