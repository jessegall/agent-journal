<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\ReplaceDocumentBody\ReplaceDocumentBodyCommand;
use Domain\Documents\Exceptions\DraftConflict;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestProjectFactory;

/**
 * The writer of an open draft replaces its whole body; a save on a version older than the draft's is refused and the
 * first save stands.
 */
#[TestsCommand(ReplaceDocumentBodyCommand::class)]
final class ReplaceDocumentBodyTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'document_closes',
        'document_drafts',
        'document_revisions',
        'documents',
        'number_groups',
    ];

    private const string SECOND_BODY = "# Goal\nShip it twice.\n";

    public function test_the_body_is_replaced_and_a_save_on_an_older_version_is_refused(): void
    {
        $this->journal->owner();

        $this->journal->run(new CreateDocumentCommand(
            'Design',
            'What we build',
            "# Goal\nShip it.\n",
            TestProjectFactory::local()->id,
        ));

        $opened = $this->journal->run(new OpenDocumentCommand('1'))->get();

        $this->journal->run(new ReplaceDocumentBodyCommand($opened->target(), self::SECOND_BODY));

        $this->assertThrows(
            fn () => $this->journal->run(new ReplaceDocumentBodyCommand($opened->target(), "# Goal\nStale.\n")),
            DraftConflict::class,
        );

        $this->assertStringContainsString(self::SECOND_BODY, DocumentDraft::query()->sole()->body);
    }
}
