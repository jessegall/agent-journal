<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\DocumentsStore;
use Domain\Documents\Enums\DocumentStatus;
use Domain\Documents\Events\DocumentUpdated;
use Domain\Documents\Resources\DocumentResource;

#[Tests(UpdateDocumentCommand::class)]
final class UpdateDocumentTest extends EngineTestCase
{
    private const string SAMPLE_DOMAIN_BLUEPRINT_REVISED = '# Domain blueprint, revised';

    public function test_the_segments_given_change(): void
    {
        $document = $this->document();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateDocumentCommand($this->actor()->getKey(), $document->id, UpdateDocumentData::from(['body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED])));

        $this->assertSame(self::SAMPLE_DOMAIN_BLUEPRINT_REVISED, $updated->body);
        $this->assertRaised(DocumentUpdated::class);
    }

    public function test_a_text_change_keeps_a_revision_and_a_status_change_does_not(): void
    {
        $document = $this->document();
        $authenticatedActorId = $this->actor()->getKey();
        $revisedData = UpdateDocumentData::from(['body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED]);
        $settledData = UpdateDocumentData::from(['status' => DocumentStatus::Settled]);

        $this->dispatch(new UpdateDocumentCommand($authenticatedActorId, $document->id, $revisedData));
        $this->dispatch(new UpdateDocumentCommand($authenticatedActorId, $document->id, $settledData));

        $this->assertDatabaseCount('document_revisions', 2);

        $this->assertDatabaseHas('document_revisions', [
            'document_id' => $document->id,
            'number' => 2,
            'body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED,
        ]);
    }

    private function document(): DocumentResource
    {
        return $this->domain(DocumentsStore::class)->create($this->actor(), CreateDocumentData::from([
            'title' => 'Domain blueprint',
            'abstract' => 'How every domain is built.',
            'body' => '# Domain blueprint',
        ]));
    }
}
