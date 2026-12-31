<?php

declare(strict_types=1);

namespace Tests\Chat;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\Commands\CreateDockItem\CreateDockItemCommand;
use Domain\Chat\Data\CreateDockItemData;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Chat\Support\RecordPanelRegistry;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Models\Document;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordPanelRegistry::class)]
final class RecordPanelRegistryTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_a_record_opens_at_one_address_from_its_card_in_the_chat_and_from_its_docked_card(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;
        $documentId = $this->documentId();
        $record = RecordReference::to(Document::class, $documentId)->toText();

        $this->dispatch(new CreateDockItemCommand($chatId, CreateDockItemData::new($record)));

        $address = route('chats.documents.show', [$chatId, $documentId], absolute: false);

        $this->get(route('chats.show', $chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('entries.items.0.card.href', $address)
            ->where('dock.items.0.card.href', $address));
    }

    public function test_the_card_of_each_record_with_a_tab_beside_the_chat_opens_there(): void
    {
        $this->actor();

        $chatId = (string) Str::ulid();
        $panels = $this->domain(RecordPanelRegistry::class);
        $reference = RecordReference::to(Document::class, $this->documentId());
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$reference])[$reference->toText()];
        $pages = app(Journal::class)->pages()->implementing(ChatRecordPanelPageLayout::class)->all();

        $this->assertNotEmpty($pages);

        foreach ($pages as $page) {
            $record = $this->recordListedBeside($page);
            $opening = $panels->openingBeside($chatId, [$record->toText() => $card])[$record->toText()];

            $this->assertSame($panels->addressOf($chatId, $record)->get(), $opening->href);
        }
    }

    /**
     * A record of the sort the page opens, by a new id.
     *
     * @param  JournalClass<ChatRecordPanelPageLayout>  $page
     * @return RecordReference
     */
    private function recordListedBeside(JournalClass $page): RecordReference
    {
        $listed = ListsRecords::of($page->attribute(SharedTab::class)->sibling);

        return RecordReference::to($listed->model, (string) Str::ulid());
    }

    /**
     * The id of a new document of the signed-in user.
     */
    private function documentId(): string
    {
        $data = CreateDocumentData::new(title: 'Blueprint', abstract: 'How every domain is built.', body: '# Blueprint');

        return $this->dispatch(new CreateDocumentCommand($data))->id;
    }
}
