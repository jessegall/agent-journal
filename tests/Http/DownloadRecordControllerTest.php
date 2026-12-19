<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Controllers\Records\DownloadRecordController;
use Domain\Documents\DocumentsApi;
use Domain\Instructions\Tests\Support\SeedsInstructions;

#[EngineTest(DownloadRecordController::class)]
final class DownloadRecordControllerTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_an_instruction_downloads_as_a_markdown_file_named_after_it(): void
    {
        $instruction = $this->instruction();

        $response = $this->get(route('records.download', [
            'type' => 'instruction',
            'id' => $instruction->id,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('tone.md', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame(self::BODY, $response->getContent());
    }

    public function test_a_document_downloads_its_body(): void
    {
        $this->actor();

        $document = $this->domain(DocumentsApi::class)->create(
            title: 'Release notes',
            abstract: new Some('What changed.'),
            body: new Some('Changelog'),
        );

        $response = $this->get(route('records.download', [
            'type' => 'document',
            'id' => $document->id,
        ]));

        $response->assertOk();
        $this->assertStringContainsString('release-notes.md', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame('Changelog', $response->getContent());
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
