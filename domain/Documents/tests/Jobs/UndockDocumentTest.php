<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Jobs;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Jobs\UndockDocument;

#[Tests(UndockDocument::class)]
final class UndockDocumentTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_deleted_document_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();

        $document = $this->domain(DocumentsApi::class)->create(
            title: 'Domain blueprint',
            abstract: new Some('How every domain is built.'),
            body: new Some('# Domain blueprint'),
        );

        $this->domain(DocumentsApi::class)->delete($document->id);

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }
}
