<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Machinery;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\Data\DocumentPanelInput;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Http\Loaders\DocumentPanelLoader;
use Domain\Documents\Tests\TestCase;
use Illuminate\Validation\ValidationException;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A document reads for a side panel by its number, as a link names it, or by its id, as a search hit or a chat card
 * does, with its text as safe HTML; an unknown id or a key of neither shape is refused.
 */
#[TestsMachinery(DocumentPanelLoader::class)]
final class DocumentPanelLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    private CreatedRecord $created;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();

        $this->created = $this->journal->asOwner(
            new CreateDocumentCommand('Design', 'What we build', "# Design\n\nThe plan.", TestProjectFactory::local()->id),
        )->get();
    }

    public function test_a_document_reads_alike_by_its_number_and_by_its_id(): void
    {
        $loader = $this->app->make(DocumentPanelLoader::class);

        $byNumber = $loader(DocumentPanelInput::validateAndCreate(['recordKey' => (string) $this->created->number]));
        $byId = $loader(DocumentPanelInput::validateAndCreate(['recordKey' => $this->created->id]));

        $this->assertSame(
            ['Design', (string) $this->created->number, true],
            [$byNumber->title, $byNumber->number, str_contains($byNumber->bodyHtml, '<h1')],
        );

        $this->assertEquals($byNumber, $byId);
    }

    public function test_an_unknown_id_is_missing_and_a_key_of_neither_shape_is_refused(): void
    {
        $loader = $this->app->make(DocumentPanelLoader::class);

        $this->assertThrows(
            fn () => $loader(DocumentPanelInput::validateAndCreate(['recordKey' => '01jzzzzzzzzzzzzzzzzzzzzzzz'])),
            DocumentMissing::class,
        );

        $this->assertThrows(
            fn () => DocumentPanelInput::validateAndCreate(['recordKey' => '../7']),
            ValidationException::class,
        );
    }
}
