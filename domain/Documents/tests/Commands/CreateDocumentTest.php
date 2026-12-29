<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Events\DocumentCreated;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateDocumentCommand::class)]
final class CreateDocumentTest extends EngineTestCase
{
    private const string TITLE = 'Domain blueprint';

    public function test_a_document_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->actorId();

        $first = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    self::TITLE,
                    'How every domain is built.',
                    '# Domain blueprint',
                ),
            ),
        );

        $second = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    self::TITLE,
                    'How every domain is built.',
                    '# Domain blueprint',
                ),
            ),
        );

        $this->assertSame(self::TITLE, $first->title);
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

    public function test_a_title_and_a_summary_take_no_line_end(): void
    {
        $this->actor();

        foreach ([["Plan\nSecond line", 'One line.'], ['Plan', "One line.\u{2028}Another."]] as [$title, $abstract]) {
            $this->assertThrows(fn () => CreateDocumentData::new($title, $abstract), ValidationException::class);
        }
    }
}
