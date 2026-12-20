<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Http\Pages\ChatDocumentPage;
use Domain\Documents\Models\Document;
use Inertia\Testing\AssertableInertia;

#[PageTest(ChatDocumentPage::class)]
final class ChatDocumentPageTest extends EngineTestCase
{
    public function test_the_docked_document_reads_in_the_panel_under_its_tab(): void
    {
        [$chatId, $dockItemId] = $this->dockedChat();

        $uri = route('chats.documents.show', [
            'inbox' => $chatId,
            'dock' => $dockItemId,
        ]);

        $this->get($uri)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.panel.openKey', ChatDocumentPage::key())
                ->has('record.title'));
    }

    public function test_a_card_of_another_chat_is_not_found(): void
    {
        [, $dockItemId] = $this->dockedChat();
        $secondChatId = $this->domain(InboxesApi::class)->create(label: 'Else', members: [$this->actor()])->id;

        $this->withExceptionHandling()
            ->get(route('chats.documents.show', [
                'inbox' => $secondChatId,
                'dock' => $dockItemId,
            ]))
            ->assertNotFound();
    }

    /**
     * A chat of the signed-in user with a document docked in it; gives the chat's id and the docked card's id.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$user])->id;

        $document = $this->dispatch(
            new CreateDocumentCommand(CreateDocumentData::new(title: 'Notes', abstract: 'Short.', body: 'Text.')),
        );

        $this->domain(ChatApi::class)->dock($chatId, RecordReference::to(Document::class, $document->id));

        $dockItemId = $this->get(route('chats.show', ['inbox' => $chatId]))->inertiaProps('dock.items.0.key');

        return [$chatId, $dockItemId];
    }
}
