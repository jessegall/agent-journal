<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\DockCreatedDocument;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsApi;

#[Tests(DockCreatedDocument::class)]
final class DockCreatedDocumentTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_document_an_agent_writes_is_docked_once_in_its_chat_only(): void
    {
        $chatId = $this->workingChat();

        $this->document();

        $this->assertSame(1, DockItem::query()->openIn($chatId)->count());
        $this->assertDatabaseCount('chat_dock_items', 1);
    }

    public function test_a_document_written_outside_a_chat_is_docked_nowhere(): void
    {
        $this->actor();

        $this->document();

        $this->assertDatabaseCount('chat_dock_items', 0);
    }

    /**
     * A new document of the signed-in actor.
     */
    private function document(): void
    {
        $this->domain(DocumentsApi::class)->create(CreateDocumentData::from([
            'title' => 'Domain blueprint',
            'abstract' => 'How every domain is built.',
            'body' => '# Domain blueprint',
        ]));
    }
}
