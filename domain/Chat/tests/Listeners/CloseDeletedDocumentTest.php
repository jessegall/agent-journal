<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\CloseDeletedDocument;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsApi;

#[Tests(CloseDeletedDocument::class)]
final class CloseDeletedDocumentTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_deleted_document_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();

        $document = $this->domain(DocumentsApi::class)->create(CreateDocumentData::from([
            'title' => 'Domain blueprint',
            'abstract' => 'How every domain is built.',
            'body' => '# Domain blueprint',
        ]));

        $this->domain(DocumentsApi::class)->delete($document->id);

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }
}
