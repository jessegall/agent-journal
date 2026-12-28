<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Controllers\Records\DownloadRecordController;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreateDocumentData;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DownloadRecordController::class)]
final class DownloadRecordControllerTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_an_instruction_downloads_as_a_markdown_file_named_after_it(): void
    {
        $instruction = $this->instruction();

        $uri = route('records.download', [
            'type' => 'instruction',
            'id' => $instruction->id,
        ]);

        $response = $this->get($uri);

        $response->assertOk();
        $this->assertStringContainsString('tone.md', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame(self::BODY, $response->getContent());
    }

    public function test_an_instruction_titled_in_symbols_downloads_as_a_plain_markdown_file(): void
    {
        $this->actor();

        $instruction = $this->dispatch(new CreateUserInstructionCommand(
            CreateUserInstructionData::new(name: '???', body: 'Answer in short sentences.'),
        ));

        $response = $this->get(route('records.download', [
            'type' => 'instruction',
            'id' => $instruction->id,
        ]));

        $response->assertOk();
        $disposition = (string) $response->headers->get('Content-Disposition');

        $this->assertStringContainsString('filename="file.md"', $disposition);
    }

    public function test_a_document_downloads_its_body(): void
    {
        $this->actor();

        $document = $this->dispatch(
            new CreateDocumentCommand(
                CreateDocumentData::new(title: 'Release notes', abstract: 'What changed.', body: 'Changelog'),
            ),
        );

        $uri = route('records.download', [
            'type' => 'document',
            'id' => $document->id,
        ]);

        $response = $this->get($uri);

        $response->assertOk();
        $this->assertStringContainsString('release-notes.md', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('Changelog', $response->getContent());
    }

    public function test_a_document_titled_in_symbols_downloads_as_a_plain_markdown_file(): void
    {
        $this->actor();

        $document = $this->dispatch(new CreateDocumentCommand(
            CreateDocumentData::new(title: '???', abstract: 'What changed.', body: 'Changelog'),
        ));

        $response = $this->get(route('records.download', [
            'type' => 'document',
            'id' => $document->id,
        ]));

        $response->assertOk();
        $disposition = (string) $response->headers->get('Content-Disposition');

        $this->assertStringContainsString('filename="file.md"', $disposition);
    }

    public function test_a_record_that_cannot_be_a_file_or_is_gone_is_not_found(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $this->get(route('records.download', [
            'type' => 'document',
            'id' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]))->assertNotFound();

        $this->get(route('records.download', [
            'type' => 'inbox',
            'id' => '01JAAAAAAAAAAAAAAAAAAAAAAA',
        ]))->assertNotFound();
    }
}
