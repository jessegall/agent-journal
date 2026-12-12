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
    private const string SAMPLE_DOMAIN_BLUEPRINT = 'Domain blueprint';

    public function test_a_document_gets_the_next_number(): void
    {
        $this->recordEvents();
        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateDocumentCommand($authenticatedActorId, CreateDocumentData::from([
            'title' => self::SAMPLE_DOMAIN_BLUEPRINT,
            'abstract' => 'How every domain is built.',
            'body' => '# Domain blueprint',
        ])));

        $second = $this->dispatch(new CreateDocumentCommand($authenticatedActorId, CreateDocumentData::from([
            'title' => self::SAMPLE_DOMAIN_BLUEPRINT,
            'abstract' => 'How every domain is built.',
            'body' => '# Domain blueprint',
        ])));

        $this->assertSame(self::SAMPLE_DOMAIN_BLUEPRINT, $first->title);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(DocumentCreated::class, fn (DocumentCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $command = new CreateDocumentCommand($this->actor()->getKey(), CreateDocumentData::from([
            'title' => '  ',
            'abstract' => 'How every domain is built.',
            'body' => '# Domain blueprint',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), DocumentRefused::class);
        $this->assertDatabaseCount('documents', 0);
    }
}
