<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Mcp\Tools\UpdateDocumentTool;
use Domain\Documents\Resources\DocumentResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateDocumentTool::class)]
final class UpdateDocumentToolTest extends EngineTestCase
{
    use AssertsRecordOwners;

    private const string NEW_BODY = '# Domain blueprint, revised';

    public function test_the_document_changes(): void
    {
        $document = $this->document();

        JournalServer::tool(UpdateDocumentTool::class, [
            'document' => $document->id,
            'body' => self::NEW_BODY,
        ])->assertHasNoErrors()->assertSee('"revision":');

        $this->assertDatabaseHas('documents', [
            'id' => $document->id,
            'body' => self::NEW_BODY,
        ]);
    }

    public function test_its_owner_the_agents_above_and_below_it_and_users_may_use_it(): void
    {
        $this->assertPassedDown(UpdateDocumentTool::class, fn (): array => [
            'document' => $this->newDocument()->id,
            'body' => self::NEW_BODY,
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
