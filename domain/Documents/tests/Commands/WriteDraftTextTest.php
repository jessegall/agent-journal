<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Support\MarkdownText;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\WriteDraftText\WriteDraftTextCommand;
use Domain\Documents\Exceptions\DraftConflict;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Support\DraftText;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A whole draft text is written into an open draft as one edit; a write on a version older than the draft's is refused
 * and the first write stands.
 */
#[TestsCommand(WriteDraftTextCommand::class)]
final class WriteDraftTextTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'document_closes',
        'document_drafts',
        'document_revisions',
        'documents',
        'number_groups',
    ];

    private const string BODY = "# Goal\nShip the kept text.\n";

    public function test_the_whole_text_is_written_and_a_stale_write_is_refused(): void
    {
        $abstract = 'The kept abstract';
        $this->journal->owner();
        $localId = TestProjectFactory::local()->id;
        $this->journal->run(new CreateDocumentCommand('Design', 'What we build', "# Goal\nShip it.\n", $localId));
        $opened = $this->journal->run(new OpenDocumentCommand('1'))->get();
        $kept = new DraftText('Kept', $abstract, MarkdownText::workingBody(self::BODY));
        $stale = new DraftText('Stale', 'Stale', MarkdownText::workingBody('Stale.'));

        $this->journal->run(new WriteDraftTextCommand($opened->target(), $kept));

        $this->assertThrows(
            fn () => $this->journal->run(new WriteDraftTextCommand($opened->target(), $stale)),
            DraftConflict::class,
        );

        $draft = DocumentDraft::query()->sole();
        $this->assertSame(['Kept', $abstract], [$draft->title, $draft->abstract]);
        $this->assertStringContainsString(self::BODY, $draft->body);
    }
}
