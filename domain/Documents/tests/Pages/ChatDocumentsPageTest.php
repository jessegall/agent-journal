<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\ChildScreen;
use App\Mcp\JournalServer;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsManyStartedAgents;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Http\ChatDocumentSource;
use Domain\Documents\Http\Pages\ChatDocumentsPage;
use Domain\Documents\Mcp\Tools\ReadDocumentTool;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatDocumentsPage::class)]
final class ChatDocumentsPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use SeedsInbox;
    use SeedsManyStartedAgents;

    public function test_the_tab_lists_the_docked_documents_each_opening_in_the_panel(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $panelAddress = route('chats.documents.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ], absolute: false);

        $this->get(route('chats.documents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatDocumentsPage::class)->key)
            ->has('items.items', 1)
            ->where('items.items.0.href', $panelAddress)
            ->where('items.items.0.group', null)
            ->has('items.items.0.number')
            ->where('dock.items.0.card.href', $panelAddress)
            ->where('dock.items.0.card.contextMenu', null));
    }

    public function test_the_tab_opens_in_a_chat_that_started_hundreds_of_agents(): void
    {
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;

        $this->startManyAgentsIn($chatId, Agent::query()->findOrFail($agent->id));

        $queries = $this->queriesOn('agents', function () use ($chatId): void {
            $this->get(route('chats.documents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
                ->has('items.items', 0));
        });

        $reads = array_filter($queries, static fn (string $sql): bool => str_contains($sql, '"origin_subject"'));

        // One list of six hundred agents comes in three parts.
        $this->assertCount(3, $reads, implode("\n", $reads));
    }

    public function test_the_reload_after_an_event_reads_the_agents_of_a_large_chat_once(): void
    {
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;

        $this->startManyAgentsIn($chatId, Agent::query()->findOrFail($agent->id));

        $this->get(route('chats.documents', ['inbox' => $chatId]))->assertInertia(function (AssertableInertia $page) use (
            $agent,
        ) {
            $this->asActor($agent, fn (): DocumentResource => $this->document('Written'));

            $queries = $this->queriesOn('agents', fn () => $page->reloadOnly('items'));
            $reads = array_filter($queries, static fn (string $sql): bool => str_contains($sql, '"origin_subject"'));

            $this->assertCount(3, $reads, implode("\n", $reads));
        });
    }

    public function test_the_tab_is_empty_for_a_chat_without_docked_documents(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;

        $this->get(route('chats.documents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 0));
    }

    public function test_the_tab_keeps_a_document_whose_card_was_closed(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $this->domain(ChatApi::class)->undockRecord(RecordReference::to(Document::class, $recordId));

        $this->get(route('chats.documents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 1)
            ->where('dock.items', []));
    }

    public function test_the_tab_lists_what_its_agent_read_or_wrote_and_what_was_mentioned(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Talk', [$user, $agent])->id;

        $unused = $this->document('Unused');
        $read = $this->document('Read');
        $mentioned = $this->document('Mentioned');
        $written = $this->asActor($agent, fn (): DocumentResource => $this->document('Written'));

        $this->asActor($agent, fn () => $this->read($read));

        $this->read($unused);

        $message = "Look at document {$mentioned->number}.";

        $this->asActor($agent, fn () => $this->domain(InboxesApi::class)->send($chatId, $message));

        $items = $this->get(route('chats.documents', ['inbox' => $chatId]))->inertiaProps('items.items');

        $this->assertEqualsCanonicalizing([$read->id, $mentioned->id, $written->id], array_column($items, 'key'));
    }

    public function test_a_report_the_agent_read_stays_out_of_the_tab(): void
    {
        $agent = $this->agentActor();
        $chatId = $this->openInbox('Talk', [$this->actor(), $agent])->id;
        $data = HandInReportData::new('What a hook costs', 'Two queries can go.', 'All of it.');

        $this->dispatch(new HandInReportCommand($data));

        $report = Document::query()->forType(DocumentType::Report)->sole()->asResource();

        $this->asActor($agent, fn () => $this->read($report));

        $this->get(route('chats.documents', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.items', []));
    }

    public function test_the_links_of_every_agent_in_the_chat_are_read_at_once(): void
    {
        $user = $this->actor();
        $accountId = $this->codexAccount('Agents');
        $agents = [$this->agentOn($accountId), $this->agentOn($accountId), $this->agentOn($accountId)];
        $ofOne = $this->openInbox('One', [$user, $agents[0]])->id;
        $ofThree = $this->openInbox('Three', [$user, ...$agents])->id;
        $source = $this->app->make(ChatDocumentSource::class);

        $this->assertSameSize(
            $this->queriesOn('links', fn (): array => $source->recordIdsIn($ofOne, self::noDockedDocuments(...))),
            $this->queriesOn('links', fn (): array => $source->recordIdsIn($ofThree, self::noDockedDocuments(...))),
        );
    }

    /**
     * The dock contains no documents.
     *
     * @return list<string>
     */
    private static function noDockedDocuments(): array
    {
        return [];
    }

    /**
     * @param  DocumentResource  $document
     * @return void
     */
    private function read(DocumentResource $document): void
    {
        JournalServer::tool(
            ReadDocumentTool::class,
            [
                'document' => $document->id,
                'scope' => 'whole',
            ],
        )->assertHasNoErrors();
    }

    /**
     * @param  string  $title
     * @return DocumentResource
     */
    private function document(string $title): DocumentResource
    {
        return $this->dispatch(new CreateDocumentCommand(CreateDocumentData::new(title: $title)));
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
