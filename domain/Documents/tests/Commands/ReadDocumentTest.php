<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Mcp\JournalServer;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\ReadDocument\ReadDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Mcp\Tools\ReadDocumentTool;
use Domain\Documents\Resources\DocumentResource;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadDocumentCommand::class)]
final class ReadDocumentTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_only_a_successful_read_links_the_document_to_the_agent(): void
    {
        $this->actor();

        $actor = $this->agentActor();
        $filter = AgentFilters::forActors($actor->actorId());
        $agent = $this->domain(AgentsApi::class)->findMany($filter)->sole();
        $document = $this->documentOfAnotherActor();
        $reader = new RecordReference('agent', $agent->id);
        $record = new RecordReference('document', $document->id);
        $links = $this->domain(LinkReader::class);

        $this->asActor($actor, fn () => $this->read($document, [
            'scope' => 'lines',
            'fromLine' => 10,
        ]))->assertHasErrors();

        $this->assertFalse($links->isLinked($reader, $record));

        $this->asActor($actor, fn () => $this->read($document, ['scope' => 'abstract']))->assertOk();

        $this->assertTrue($links->isLinked($reader, $record));
    }

    /**
     * What the tool gives of the document to the signed-in actor.
     *
     * @param  DocumentResource  $document
     * @param  array<string, mixed>  $scope
     * @return TestResponse
     */
    private function read(DocumentResource $document, array $scope): TestResponse
    {
        return JournalServer::tool(ReadDocumentTool::class, [
            'document' => $document->id,
            ...$scope,
        ]);
    }

    /**
     * @return DocumentResource
     */
    private function documentOfAnotherActor(): DocumentResource
    {
        return $this->asActor($this->newActor(), fn () => $this->dispatch(
            new CreateDocumentCommand(CreateDocumentData::new(title: 'Notes', abstract: 'Short.', body: 'Read me.')),
        ));
    }
}
