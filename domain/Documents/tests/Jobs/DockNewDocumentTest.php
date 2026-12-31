<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Jobs;

use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\HandInReport\HandInReportCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\HandInReportData;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Jobs\DockNewDocument;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DockNewDocument::class)]
final class DockNewDocumentTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_document_an_agent_writes_is_docked_once_in_its_chat_only(): void
    {
        $chatId = $this->workingChat();

        $this->document();

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page->has('dock.items', 1));
    }

    #[TestWith([DocumentType::Document, 1])]
    #[TestWith([DocumentType::Report, 0])]
    public function test_only_a_document_that_is_handed_in_is_docked(DocumentType $type, int $cards): void
    {
        $chatId = $this->workingChat();
        $data = HandInReportData::new('A chart', 'Four kinds.', 'All of it.', $type);

        $this->dispatch(new HandInReportCommand($data));

        $this->get("/chats/{$chatId}")
            ->assertInertia(fn (AssertableInertia $page) => $page->has('dock.items', $cards));
    }

    public function test_a_document_written_outside_a_chat_is_docked_nowhere(): void
    {
        $this->actor();

        $chatId = $this->dockChat();

        $this->document();

        $this->get("/chats/{$chatId}")->assertInertia(fn (AssertableInertia $page) => $page->has('dock.items', 0));
    }

    /**
     * A new document of the signed-in actor.
     */
    private function document(): void
    {
        $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    title: 'Domain blueprint',
                    abstract: 'How every domain is built.',
                    body: '# Domain blueprint',
                ),
            ),
        );
    }
}
