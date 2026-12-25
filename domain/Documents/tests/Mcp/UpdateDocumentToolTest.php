<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Mcp\Tools\UpdateDocumentTool;
use Domain\Documents\Resources\DocumentResource;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(UpdateDocumentTool::class)]
final class UpdateDocumentToolTest extends EngineTestCase
{
    use AssertsRecordOwners;

    private const string SAMPLE_DOMAIN_BLUEPRINT_REVISED = '# Domain blueprint, revised';

    public function test_the_document_changes(): void
    {
        $document = $this->document();

        JournalServer::tool(UpdateDocumentTool::class, [
            'document' => $document->id,
            'body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED,
        ])->assertHasNoErrors()->assertSee('"revision":');

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED,
        ]);
    }

    public function test_only_its_owner_the_agents_above_it_and_users_may_use_it(): void
    {
        $this->assertOnlyForOwners(UpdateDocumentTool::class, fn (): array => [
            'document' => $this->newDocument()->id,
            'body' => self::SAMPLE_DOMAIN_BLUEPRINT_REVISED,
        ]);
    }

    private function document(): DocumentResource
    {
        $this->actor();

        return $this->newDocument();
    }

    /**
     * A new document of who acts now.
     */
    private function newDocument(): DocumentResource
    {
        return $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(
                    title: 'Domain blueprint',
                    abstract: 'How every domain is built.',
                    body: '# Domain blueprint',
                ),
            ),
        );
    }
}
