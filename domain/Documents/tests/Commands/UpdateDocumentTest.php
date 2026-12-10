<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Events\DocumentUpdated;
use Domain\Documents\Resources\DocumentResource;

#[Tests(UpdateDocumentCommand::class)]
final class UpdateDocumentTest extends EngineTestCase
{
    public function test_the_parts_given_change(): void
    {
        $document = $this->document();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateDocumentCommand($this->actor()->getKey(), $document->id, new UpdateDocumentData(body: '# Domain blueprint, revised')));

        $this->assertSame('# Domain blueprint, revised', $updated->body);
        $this->assertRaised(DocumentUpdated::class);
    }

    private function document(): DocumentResource
    {
        return $this->domain(DocumentsDomain::class)->create($this->actor(), new CreateDocumentData('Domain blueprint', 'How every domain is built.', '# Domain blueprint'));
    }
}
