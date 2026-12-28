<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Tests\Support\SeedsToolCalls;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Jobs\MarkNewDocument;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MarkNewDocument::class)]
final class MarkNewDocumentTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsToolCalls;

    private Actor $agent;

    private string $chatId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->actor();
        $this->agent = $this->newActor();

        $this->chatId = $this->openInbox('Talk', [$user, $this->agent])->id;
    }

    public function test_a_document_created_in_a_chat_shows_in_the_chat_itself_with_its_title_and_opens_the_document(): void
    {
        $documentId = $this->createDocumentInChat();

        $address = route('chats.documents.show', [$this->chatId, $documentId], absolute: false);

        $this->get(route('chats.show', $this->chatId))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.items', 1)
            ->where('entries.items.0.text', __('documents.mark.created'))
            ->where('entries.items.0.details.0.value', 'Fix the socket')
            ->where('entries.items.0.isInline', true)
            ->where('entries.items.0.href', $address)
            ->where('entries.items.0.panelHref', $address));
    }

    public function test_a_document_created_outside_a_run_leaves_no_line(): void
    {
        $this->dispatch(
            new CreateDocumentCommand(CreateDocumentData::new(title: 'Fix the socket', abstract: 'How', body: 'First this.')),
        );

        $this->assertDatabaseCount('chat_marks', 0);
    }

    /**
     * Creates a document as the agent in a run of the chat, and gives its id.
     */
    private function createDocumentInChat(): string
    {
        $this->enterChatRun($this->startChatRun($this->agent, $this->chatId));

        $command = new CreateDocumentCommand(
            CreateDocumentData::new(title: 'Fix the socket', abstract: 'How', body: 'First this.'),
        );

        return $this->asActor($this->agent, fn () => $this->dispatch($command))->id;
    }
}
