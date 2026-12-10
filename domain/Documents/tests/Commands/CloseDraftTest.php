<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use Domain\Documents\Commands\CloseDraft\CloseDraftCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Enums\CloseCause;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Tests\TestCase;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A document's open draft closes: unchanged, it closes into the current revision without publishing, and it is gone.
 */
#[TestsCommand(CloseDraftCommand::class)]
final class CloseDraftTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'document_closes',
        'document_drafts',
        'document_revisions',
        'documents',
        'number_groups',
        'record_settlements',
    ];

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }

    public function test_an_unchanged_draft_closes_without_publishing(): void
    {
        $this->journal->actAsUserId(TestId::of(1));
        $projectId = TestProjectFactory::local()->id;
        $create = new CreateDocumentCommand('Design', 'What we build', "# Goal\nShip it.\n", $projectId);
        $this->journal->run($create);
        $this->journal->run(new OpenDocumentCommand('1'));
        $document = Document::query()->sole();
        $draft = DocumentDraft::query()->sole();

        $closed = $this->journal->asSystem(new CloseDraftCommand($document->id, $draft->id, CloseCause::Author))->get();

        $this->assertSame([1, false], [$closed->revisionNumber, $closed->isPublished]);
        $this->assertSame(0, DocumentDraft::query()->count());
    }
}
