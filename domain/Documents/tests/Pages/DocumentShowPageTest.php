<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Records\Commands\HandOverRecord\HandOverRecordCommand;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Http\Pages\DocumentDetailsPage;
use Domain\Documents\Http\Pages\DocumentHistoryPage;
use Domain\Documents\Http\Pages\DocumentShowPage;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(DocumentShowPage::class)]
final class DocumentShowPageTest extends EngineTestCase
{
    use OpensRecordMenus;
    use SeedsDocuments;

    public function test_a_document_opens_on_its_full_page_with_its_panels_closed(): void
    {
        $this->actor();

        $document = $this->document();

        $this->get(route('documents.show', $document->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('editor/Editor')
            ->where('title', $document->title)
            ->where('text.title', $document->title)
            ->where('text.body', self::FIRST_BODY)
            ->where('textFields.contextMenu.mark', "record/document:{$document->id}")
            ->where('text.primaryAction', null)
            ->where('breadcrumbs.0.href', route('documents.index'))
            ->where('panels.0.key', ChildScreen::of(DocumentHistoryPage::class)->key)
            ->where('panels.1.key', ChildScreen::of(DocumentDetailsPage::class)->key)
            ->missing('panel.openKey'));
    }

    public function test_a_record_the_text_names_by_its_id_comes_with_its_number_and_page(): void
    {
        $this->actor();

        $named = $this->document();
        $document = $this->document();

        $this->writeLater($document, "See document:{$named->id}.");

        $this->get(route('documents.show', $document->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.body', "See document:{$named->id}.")
            ->where("text.recordNames.document:{$named->id}.label", "document {$named->number}")
            ->where("text.recordNames.document:{$named->id}.href", route('documents.show', $named->id)));
    }

    public function test_what_is_typed_is_saved_and_an_emptied_text_stays_empty(): void
    {
        $this->actor();

        $document = $this->document();
        $href = route('documents.show', $document->id);
        $shown = $this->get($href);
        $text = $shown->inertiaProps('text');
        $saveHref = $shown->inertiaProps('textAddress.saveHref');

        $this->from($href)->post($saveHref, [
            'title' => $text['title'],
            'body' => '',
            'textVersion' => $text['textVersion'],
        ])->assertRedirect($href);

        $this->assertTrue(Document::query()->findOrFail($document->id)->body->isEmpty());
    }

    public function test_the_time_under_the_title_is_that_of_the_text_and_no_other_change_moves_it(): void
    {
        $this->actor();

        $document = $this->document();
        $written = $this->writtenAt($document);
        $receiver = $this->newActor();

        $this->travel(1)->hours();

        $this->dispatch(
            new UpdateDocumentCommand(
                $document->id,
                UpdateDocumentData::fromDocumentStatus(DocumentStatus::Settled),
            ),
        );

        $this->assertSame($written, $this->writtenAt($document));

        $this->travel(1)->hours();
        $this->dispatch(new HandOverRecordCommand("document:{$document->id}", $receiver->actorId(), staysShared: true));

        $this->assertSame($written, $this->writtenAt($document));

        $this->asActor($receiver, fn (): DocumentResource => $this->writeLater($document, 'Newer.'));

        $this->assertSame(now()->toIso8601String(), $this->writtenAt($document));
    }

    public function test_a_text_written_on_an_older_version_comes_back_as_an_error(): void
    {
        $this->actor();

        $document = $this->document();
        $href = route('documents.show', $document->id);
        $shown = $this->get($href);
        $text = $shown->inertiaProps('text');
        $saveHref = $shown->inertiaProps('textAddress.saveHref');

        $this->writeLater($document, 'Newer.');

        $this->withExceptionHandling()
            ->from($href)
            ->post($saveHref, [
                'body' => 'Older.',
                'textVersion' => $text['textVersion'],
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'body' => 'Newer.',
        ]);
    }

    public function test_a_draft_offers_to_publish_it(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->get(route('documents.show', $draft->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('text.authorLine', __('core.editor.draft_line'))
            ->where('text.primaryAction.label', __('core.editor.actions.publish')));
    }

    public function test_deleting_the_document_asks_with_its_title(): void
    {
        $this->actor();

        $document = $this->document();

        $menu = $this->menuOn($this->get(route('documents.show', $document->id)), 'textFields');
        $delete = array_last($menu['groups'])['items'][0]['action']['page'];

        $this->assertSame(__('documents.actions.delete_question', ['name' => $document->title]), $delete['confirm']);
    }

    public function test_an_unknown_document_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/documents/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    /**
     * The time the page of the document gives its text.
     */
    private function writtenAt(DocumentResource $document): string
    {
        return $this->get(route('documents.show', $document->id))->inertiaProps('text.authorTime');
    }
}
