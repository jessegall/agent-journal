<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Events\DocumentCreated;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateDocumentCommand::class)]
final class CreateDocumentTest extends EngineTestCase
{
    private const string SAMPLE_DOMAIN_BLUEPRINT = 'Domain blueprint';

    public function test_a_document_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    self::SAMPLE_DOMAIN_BLUEPRINT,
                    'How every domain is built.',
                    '# Domain blueprint',
                ),
            ),
        );

        $second = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    self::SAMPLE_DOMAIN_BLUEPRINT,
                    'How every domain is built.',
                    '# Domain blueprint',
                ),
            ),
        );

        $this->assertSame(self::SAMPLE_DOMAIN_BLUEPRINT, $first->title);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(DocumentCreated::class, fn (DocumentCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $this->actor();

        $this->assertThrows(fn () => $this->dispatch(new CreateDocumentCommand(
            CreateDocumentData::new('  ', 'How every domain is built.', '# Domain blueprint'),
        )), ValidationException::class);

        $this->assertDatabaseCount('documents', 0);
    }
}
