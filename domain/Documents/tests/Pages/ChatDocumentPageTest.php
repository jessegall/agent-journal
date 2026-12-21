<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Http\Pages\ChatDocumentPage;
use Domain\Documents\Models\Document;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(ChatDocumentPage::class)]
final class ChatDocumentPageTest extends EngineTestCase
{
    public function test_the_docked_document_reads_in_the_panel_under_its_tab(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $uri = route('chats.documents.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ]);

        $this->get($uri)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('layout.panel.openKey', ChildScreen::of(ChatDocumentPage::class)->key)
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

    /**
     * A chat of the signed-in user with a document docked in it; gives the chat's id and the id of its record.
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

        return [$chatId, $document->id];
    }
}
