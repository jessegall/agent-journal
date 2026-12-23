<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Engine\Records\Contracts\LinkReader;
use App\Engine\Records\RecordReference;
use App\Mcp\JournalServer;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Commands\ReadDocument\ReadDocumentCommand;
use Domain\Documents\Commands\UpdateDocument\UpdateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Exceptions\DocumentRefused;
use Domain\Documents\Mcp\Tools\ReadDocumentTool;
use Domain\Documents\Resources\DocumentResource;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(ReadDocumentTool::class)]
#[CommandTest(ReadDocumentCommand::class)]
final class ReadDocumentToolTest extends EngineTestCase
{
    use SeedsAccounts;

    /**
     * The body.
     */
    private const string BODY = <<<'MARKDOWN'
        # Harbour
        Intro.
        ## Cranes
        Lifts.
        ```
        ## Painted
        ```
        ## Ships
        Sails.
        MARKDOWN;

    public function test_another_actor_reads_the_whole_document_by_its_id(): void
    {
        $this->actor();

        $document = $this->documentOfAnotherActor();

        $this->read($document, ['scope' => 'whole'])
            ->assertSee(['"lineCount":9', '"fromLine":1', '"toLine":9', 'Intro.', 'Sails.']);
    }

    public function test_the_tool_does_not_open_a_draft_even_for_its_writer(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftDocumentCommand());

        $this->read($draft, ['scope' => 'whole'])->assertHasErrors();
    }

    public function test_the_abstract_comes_alone(): void
    {
        $this->actor();

        $this->read($this->documentOfAnotherActor(), ['scope' => 'abstract'])
            ->assertSee('Short.')
            ->assertDontSee('Intro.');
    }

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

    public function test_the_chapters_name_their_lines_and_a_heading_in_code_is_none(): void
    {
        $this->actor();

        $this->read($this->documentOfAnotherActor(), ['scope' => 'chapters'])
            ->assertSee([
                '{"chapter":1,"heading":"Harbour","level":1,"fromLine":1,"toLine":9}',
                '{"chapter":2,"heading":"Cranes","level":2,"fromLine":3,"toLine":7}',
                '{"chapter":3,"heading":"Ships","level":2,"fromLine":8,"toLine":9}',
            ])
            ->assertDontSee('"heading":"Painted"');
    }

    public function test_one_chapter_is_read_by_its_number_or_its_heading(): void
    {
        $this->actor();

        $document = $this->documentOfAnotherActor();

        foreach (['2', 'cranes'] as $chapter) {
            $this->read($document, [
                'scope' => 'chapter',
                'chapter' => $chapter,
            ])
                ->assertSee('Lifts.')
                ->assertDontSee(['Intro.', 'Sails.']);
        }

        $this->read($document, [
            'scope' => 'chapter',
            'chapter' => 'Bridges',
        ])
            ->assertHasErrors([DocumentRefused::chapterMissing($document->number, 'Bridges')->getMessage()]);
    }

    public function test_some_lines_are_read(): void
    {
        $this->actor();

        $document = $this->documentOfAnotherActor();

        $this->read($document, [
            'scope' => 'lines',
            'fromLine' => 2,
            'toLine' => 4,
        ])
            ->assertSee(['Intro.', 'Lifts.'])
            ->assertDontSee('Sails.');

        $this->read($document, [
            'scope' => 'lines',
            'fromLine' => 8,
        ])->assertSee(['"toLine":9', 'Sails.']);

        $this->read($document, [
            'scope' => 'lines',
            'fromLine' => 10,
        ])
            ->assertHasErrors([DocumentRefused::linesMissing($document->number, 9)->getMessage()]);
    }

    public function test_the_revisions_are_listed_and_an_earlier_one_is_read(): void
    {
        $document = $this->documentOfAnotherActor();

        $this->asActor($this->newActor(), fn () => $this->dispatch(
            new UpdateDocumentCommand($document->id, UpdateDocumentData::new(body: 'Rewritten.')),
        ));

        $this->actor();

        $this->read($document, ['scope' => 'revisions'])->assertSee(['"revision":2', '"revision":1', '"savedAt"']);
        $this->read($document, ['scope' => 'whole'])->assertSee(['"revision":2', 'Rewritten.']);
        $this->read($document, ['scope' => 'whole', 'revision' => 1])->assertSee(['"revision":1', 'Sails.']);

        $this->read($document, ['scope' => 'whole', 'revision' => 9])
            ->assertHasErrors([DocumentRefused::revisionMissing($document->number, 9)->getMessage()]);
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
            new CreateDocumentCommand(CreateDocumentData::new(title: 'Notes', abstract: 'Short.', body: self::BODY)),
        ));
    }
}
