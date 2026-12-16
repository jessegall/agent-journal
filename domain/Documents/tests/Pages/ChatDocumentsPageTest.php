<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\ChatApi;
use Domain\Core\Inboxes\Data\CreateInboxData;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Docking\DockableDocument;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Http\Pages\ChatDocumentsPage;
use Inertia\Testing\AssertableInertia;

#[PageTest(ChatDocumentsPage::class)]
final class ChatDocumentsPageTest extends EngineTestCase
{
    public function test_the_tab_lists_the_docked_documents_each_opening_in_the_panel(): void
    {
        [$chatId, $dockItemId] = $this->dockedChat();
        $panelAddress = route('chats.documents.show', ['inbox' => $chatId, 'dock' => $dockItemId]);

        $this->get(route('chats.documents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('layout.panel.openKey', ChatDocumentsPage::key())
            ->has('items', 1)
            ->where('items.0.href', $panelAddress)
            ->where('dock.items.0.card.href', $panelAddress)
            ->where('dock.items.0.card.contextMenu', null));
    }

    public function test_the_tab_is_empty_for_a_chat_without_docked_documents(): void
    {
        $chatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$this->actor()])->id;

        $this->get(route('chats.documents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items', 0));
    }

    /**
     * A chat of the signed-in user with a document docked in it; gives the chat's id and the docked card's id.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(CreateInboxData::from(['label' => 'Talk']), [$user])->id;

        $document = $this->domain(DocumentsApi::class)->create(CreateDocumentData::from([
            'title' => 'Notes',
            'abstract' => 'Short.',
            'body' => 'Text.',
        ]));

        $this->domain(ChatApi::class)->dock($chatId, new DockableDocument($document->id));

        $dockItemId = $this->get(route('chats.show', ['inbox' => $chatId]))->inertiaProps('dock.items.0.key');

        return [
            $chatId,
            $dockItemId,
        ];
    }
}
