<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\DocumentsStore;
use Domain\Documents\Events\DocumentUpdated;
use Domain\Documents\Resources\DocumentResource;

#[Tests(UpdateDocumentCommand::class)]
final class UpdateDocumentTest extends EngineTestCase
{
    private const string SAMPLE_DOMAIN_BLUEPRINT_REVISED = '# Domain blueprint, revised';

    public function test_the_parts_given_change(): void
    {
        $document = $this->document();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateDocumentCommand($this->actor()->getKey(), $document->id, new UpdateDocumentData(body: self::SAMPLE_DOMAIN_BLUEPRINT_REVISED)));

        $this->assertSame(self::SAMPLE_DOMAIN_BLUEPRINT_REVISED, $updated->body);
        $this->assertRaised(DocumentUpdated::class);
    }

    private function document(): DocumentResource
    {
        return $this->domain(DocumentsStore::class)->create($this->actor(), new CreateDocumentData('Domain blueprint', 'How every domain is built.', '# Domain blueprint'));
    }
}
