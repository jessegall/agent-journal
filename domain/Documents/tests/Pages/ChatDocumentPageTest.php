<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\PageAboveReader;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Http\Pages\ChatDocumentPage;
use Domain\Documents\Models\Document;
use Inertia\Support\Header;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatDocumentPage::class)]
final class ChatDocumentPageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_docked_document_reads_in_the_panel_under_its_tab(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $uri = route('chats.documents.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ]);

        $this->get($uri)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('panel.openKey', ChildScreen::of(ChatDocumentPage::class)->key)
                ->where('panel.component.path', 'exports/DocumentReading')
                ->has('record.title'));
    }

    public function test_a_document_that_does_not_exist_opens_the_chat_alone(): void
    {
        [$chatId] = $this->dockedChat();

        $this->withExceptionHandling()
            ->get(route('chats.documents.show', [
                'inbox' => $chatId,
                'record' => $chatId,
            ]))
            ->assertRedirect(route('chats.show', $chatId));
    }

    public function test_a_panel_that_reads_again_after_its_document_was_deleted_learns_which_page_to_open(): void
    {
        [$chatId, $documentId] = $this->dockedChat();

        $uri = route('chats.documents.show', [
            'inbox' => $chatId,
            'record' => $documentId,
        ]);

        $page = $this->get($uri)->inertiaPage();

        $this->dispatch(new DeleteDocumentCommand($documentId));

        $this->withExceptionHandling()
            ->withHeaders([
                Header::INERTIA => 'true',
                Header::VERSION => $page['version'],
                Header::PARTIAL_COMPONENT => $page['component'],
                Header::PARTIAL_ONLY => 'record',
            ])
            ->get($uri)
            ->assertNotFound()
            ->assertHeader(PageAboveReader::HEADER, route('chats.show', $chatId));
    }

    /**
     * A chat of the signed-in user with a document docked in it; gives the chat's id and the id of its record.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $document = $this->dispatch(
            new CreateDocumentCommand(CreateDocumentData::new(title: 'Notes', abstract: 'Short.', body: 'Text.')),
        );

        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Document::class, $document->id));

        return [$chatId, $document->id];
    }
}
