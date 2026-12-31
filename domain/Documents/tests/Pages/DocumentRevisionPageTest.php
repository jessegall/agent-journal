<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use Domain\Documents\Http\Pages\DocumentRevisionPage;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DocumentRevisionPage::class)]
final class DocumentRevisionPageTest extends EngineTestCase
{
    use SeedsDocuments;

    public function test_an_earlier_version_is_only_read_and_can_be_restored(): void
    {
        $this->actor();

        $document = $this->document();

        $this->writeLater($document, 'Second text.');

        $href = route('documents.revision', [
            'document' => $document->id,
            'revision' => 1,
        ]);

        $page = $this->get($href)->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.body', self::FIRST_BODY)
            ->where('textAddress.saveHref', null)
            ->where('text.previousBody', null)
            ->where('versions.1.isShown', true)
            ->where('panel.openKey', 'history'));

        $this->from($href)
            ->post($page->inertiaProps('text.primaryAction.href'))
            ->assertRedirect(route('documents.show', $document->id));

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'body' => self::FIRST_BODY,
        ]);
    }

    public function test_a_revision_the_document_does_not_have_opens_the_document(): void
    {
        $this->actor();

        $document = $this->document();

        $this->withExceptionHandling()
            ->get(route('documents.revision', [
                'document' => $document->id,
                'revision' => 9,
            ]))
            ->assertRedirect(route('documents.show', $document->id));
    }
}
