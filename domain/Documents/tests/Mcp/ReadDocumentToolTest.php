<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Documents\Exceptions\DocumentRefused;
use Domain\Documents\Mcp\Tools\ReadDocumentTool;
use Domain\Documents\Resources\DocumentResource;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(ReadDocumentTool::class)]
final class ReadDocumentToolTest extends EngineTestCase
{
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

    public function test_another_actor_reads_the_whole_document_by_its_number(): void
    {
        $this->actor();

        $document = $this->documentOfAnotherActor();

        $this->read($document, ['scope' => 'whole'])
            ->assertSee(['"lineCount":9', '"fromLine":1', '"toLine":9', 'Intro.', 'Sails.']);
    }

    public function test_the_abstract_comes_alone(): void
    {
        $this->actor();

        $this->read($this->documentOfAnotherActor(), ['scope' => 'abstract'])
            ->assertSee('Short.')
            ->assertDontSee('Intro.');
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
