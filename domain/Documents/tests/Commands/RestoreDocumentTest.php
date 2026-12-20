<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use Domain\Documents\Commands\RestoreDocument\RestoreDocumentCommand;
use Domain\Documents\Events\DocumentRestored;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RestoreDocumentCommand::class)]
final class RestoreDocumentTest extends EngineTestCase
{
    use SeedsDocuments;

    public function test_the_earlier_text_comes_back_and_the_one_it_replaces_stays_in_the_history(): void
    {
        $this->actor();

        $document = $this->document();

        $this->writeLater($document, 'Second text.');

        $this->recordEvents();

        $first = Document::query()->findOrFail($document->id)->findRevision(1)->get();

        $restored = $this->dispatch(new RestoreDocumentCommand($document->id, $first->id));

        $this->assertSame(self::FIRST_BODY, $restored->body->get());
        $this->assertRaised(DocumentRestored::class);

        $this->assertDatabaseHas('document_revisions', [
            'number' => 2,
            'body' => 'Second text.',
        ]);

        $this->assertDatabaseHas('document_revisions', [
            'number' => 3,
            'body' => self::FIRST_BODY,
        ]);
    }
}
