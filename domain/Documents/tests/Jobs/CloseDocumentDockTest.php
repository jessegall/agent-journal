<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Jobs\CloseDocumentDock;

#[Tests(CloseDocumentDock::class)]
final class CloseDocumentDockTest extends EngineTestCase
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
