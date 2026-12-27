<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Events;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DeleteDocument\DeleteDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Events\DocumentDeleted;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DocumentDeleted::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class DocumentDeletedTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_deleted_document_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();

        $document = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    title: 'Domain blueprint',
                    abstract: 'How every domain is built.',
                    body: '# Domain blueprint',
                ),
            ),
        );

        $this->dispatch(new DeleteDocumentCommand($document->id));

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }
}
