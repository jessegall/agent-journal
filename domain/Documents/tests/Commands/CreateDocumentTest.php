<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Contracts\Documents\DocumentSource;
use Domain\Documents\Exceptions\DraftMarkdownInvalid;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A document starts with Markdown it can be published with again: what its own draft could never close is refused.
 */
#[TestsCommand(CreateDocumentCommand::class)]
final class CreateDocumentTest extends TestCase
{
    use CommitsHookRecords;

    private const string GOOD_TEXT = "# Design\n\nWhat we build.\n";

    /**
     * The bus commits these commands for real, so these tables are emptied around each test.
     */
    private const array TABLES = [
        'document_revisions',
        'documents',
        'number_groups',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_document_starts_with_its_first_revision(): void
    {
        $created = $this->bus()->run(new CreateDocumentCommand('Design', 'What we build', self::GOOD_TEXT, TestProjectFactory::local()->id))->get();

        $this->assertSame(self::GOOD_TEXT, $this->app->make(DocumentSource::class)->show($created->number)->body);
    }

    public function test_markdown_its_draft_could_never_close_is_refused(): void
    {
        $this->assertThrows(
            fn () => $this->bus()->run(new CreateDocumentCommand('Design', 'What we build', "## Checked\n", TestProjectFactory::local()->id)),
            DraftMarkdownInvalid::class,
        );
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }
}
