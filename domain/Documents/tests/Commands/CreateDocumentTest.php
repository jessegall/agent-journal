<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Events\DocumentCreated;
use Domain\Documents\Exceptions\DocumentRefused;

#[Tests(CreateDocumentCommand::class)]
final class CreateDocumentTest extends EngineTestCase
{
    public function test_a_document_gets_the_next_number(): void
    {
        $this->recordEvents();
        $actor = $this->actor()->getKey();

        $first = $this->dispatch(new CreateDocumentCommand($actor, new CreateDocumentData('Domain blueprint', 'How every domain is built.', '# Domain blueprint')));
        $second = $this->dispatch(new CreateDocumentCommand($actor, new CreateDocumentData('Domain blueprint', 'How every domain is built.', '# Domain blueprint')));

        $this->assertSame('Domain blueprint', $first->title);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(DocumentCreated::class, fn (DocumentCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $command = new CreateDocumentCommand($this->actor()->getKey(), new CreateDocumentData('  ', 'How every domain is built.', '# Domain blueprint'));

        $this->assertThrows(fn () => $this->dispatch($command), DocumentRefused::class);
        $this->assertDatabaseCount('documents', 0);
    }
}
