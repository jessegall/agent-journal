<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\SaveDocumentDraft\SaveDocumentDraftCommand;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Exceptions\DraftConflict;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The editor saves a draft's title, abstract and body as one action; a save on a version older than the draft's is
 * refused and changes none of the three.
 */
#[TestsCommand(SaveDocumentDraftCommand::class)]
final class SaveDocumentDraftTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'document_closes',
        'document_drafts',
        'document_revisions',
        'documents',
        'number_groups',
    ];

    private const string BODY = "# Goal\nShip it twice.\n";

    public function test_title_abstract_and_body_are_saved_together(): void
    {
        $abstract = 'What we ship';
        $opened = $this->openedDraft();

        $this->journal->run(new SaveDocumentDraftCommand($opened->target(), 'Plan', $abstract, self::BODY));

        $draft = DocumentDraft::query()->sole();
        $this->assertSame(['Plan', $abstract], [$draft->title, $draft->abstract]);
        $this->assertStringContainsString(self::BODY, $draft->body);
    }

    public function test_a_save_on_an_older_version_changes_nothing(): void
    {
        $abstract = 'What we ship';
        $opened = $this->openedDraft();
        $this->journal->run(new SaveDocumentDraftCommand($opened->target(), 'Plan', $abstract, self::BODY));

        $this->assertThrows(
            fn () => $this->journal->run(new SaveDocumentDraftCommand($opened->target(), 'Stale', 'Stale', 'Stale.')),
            DraftConflict::class,
        );

        $draft = DocumentDraft::query()->sole();
        $this->assertSame(['Plan', $abstract], [$draft->title, $draft->abstract]);
        $this->assertStringContainsString(self::BODY, $draft->body);
    }

    private function openedDraft(): DraftReference
    {
        $this->journal->owner();
        $localId = TestProjectFactory::local()->id;
        $this->journal->run(new CreateDocumentCommand('Design', 'What we build', "# Goal\nShip it.\n", $localId));

        return $this->journal->run(new OpenDocumentCommand('1'))->get();
    }
}
