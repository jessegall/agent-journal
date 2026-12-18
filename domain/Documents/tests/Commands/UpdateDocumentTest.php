<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\DocumentsApi;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Events\DocumentUpdated;
use Domain\Documents\Resources\DocumentResource;

#[CommandTest(UpdateDocumentCommand::class)]
final class UpdateDocumentTest extends EngineTestCase
{
    private const string SAMPLE_DOMAIN_BLUEPRINT_REVISED = '# Domain blueprint, revised';

    public function test_the_segments_given_change(): void
    {
        $document = $this->document();

        $this->recordEvents();

        $this->actor();

        $updated = $this->dispatch(
            new UpdateDocumentCommand(
                $document->id,
                UpdateDocumentData::from(['body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED]),
            ),
        );

        $this->assertSame(self::SAMPLE_DOMAIN_BLUEPRINT_REVISED, $updated->body->get());
        $this->assertRaised(DocumentUpdated::class);
    }

    public function test_a_text_change_keeps_a_revision_and_a_status_change_does_not(): void
    {
        $document = $this->document();
        $authenticatedActorId = $this->actor()->getKey();
        $revisedData = UpdateDocumentData::from(['body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED]);
        $settledData = UpdateDocumentData::from(DocumentStatus::Settled);

        $this->dispatch(new UpdateDocumentCommand($document->id, $revisedData));
        $this->dispatch(new UpdateDocumentCommand($document->id, $settledData));

        $this->assertDatabaseCount('document_revisions', 2);

        $this->assertDatabaseHas('document_revisions', [
            'document_id' => $document->id,
            'number' => 2,
            'body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED,
        ]);
    }

    private function document(): DocumentResource
    {
        $this->actor();

        return $this->domain(DocumentsApi::class)->create(
            title: 'Domain blueprint',
            abstract: new Some('How every domain is built.'),
            body: new Some('# Domain blueprint'),
        );
    }
}
