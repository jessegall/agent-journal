<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Access\Exceptions\ActorNotAllowed;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\RecoverDraft\RecoverDraftCommand;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Dtos\RetainedDraftAddress;
use Domain\Documents\Dtos\SectionEdit;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestProjectFactory;

/**
 * The owner opens a draft that a session left unsaveable as a new draft of its document, holding its text; a draft
 * that was never kept is missing.
 */
#[TestsCommand(RecoverDraftCommand::class)]
final class RecoverDraftTest extends TestCase
{
    use RefreshHookDatabase;

    private const string INVALID_TABLE = "| Missing | Dashes |\n| A | B |";

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }

    public function test_a_kept_draft_opens_again_as_the_documents_draft(): void
    {
        $retained = $this->leaveUnsaveableDraft();

        $reference = $this->journal->asOwner(new RecoverDraftCommand($retained, 1))->get();

        $this->assertInstanceOf(DraftReference::class, $reference);
        $this->assertSame(1, $reference->documentNumber);
        $this->assertSame(1, DocumentDraft::query()->count());
    }

    public function test_a_draft_that_was_never_kept_is_refused(): void
    {
        $retained = $this->leaveUnsaveableDraft();
        $never = new RetainedDraftAddress($retained->documentId, Str::lower((string) Str::ulid()));
        $unknown = fn () => $this->journal->asOwner(new RecoverDraftCommand($never, 1));

        $this->assertThrows($unknown, ActorNotAllowed::class);
    }

    /**
     * A subagent edits a document into text that does not save and its session ends, so its draft is kept for recovery.
     */
    private function leaveUnsaveableDraft(): RetainedDraftAddress
    {
        $editor = $this->journal->owner()->signedStart('Document editor', 'writing-subagent');
        $subagent = $this->journal->agentCalled('Document editor');
        $this->journal->actAsAgentIds($subagent->id, $editor->session->id);
        $document = $this->journal->run(
            new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id),
        )->get();
        $opened = $this->journal->run(new OpenDocumentCommand($document->id, 1))->get();
        $target = new DraftTarget($document->id, $opened->token, $opened->version);
        $this->journal->run(new EditDocumentCommand($target, new SectionEdit('1', self::INVALID_TABLE)));
        $this->journal->asOwner(new StopAgentCommand($subagent->id));

        $kept = RetainedDraft::query()->sole();

        return new RetainedDraftAddress($kept->document_id, $kept->id);
    }
}
