<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use Domain\Documents\Commands\CloseEndedSessionDraft\CloseEndedSessionDraftCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Dtos\SectionEdit;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Tests\TestCase;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestProjectFactory;

/**
 * The draft an agent held in a session that ended closes: a valid change becomes the next revision, one that cannot be
 * saved is kept for recovery, and a session that held none changes nothing.
 */
#[TestsCommand(CloseEndedSessionDraftCommand::class)]
final class CloseEndedSessionDraftTest extends TestCase
{
    use RefreshHookDatabase;

    private const string INVALID_TABLE = "| Missing | Dashes |\n| A | B |";

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }

    public function test_a_changed_draft_becomes_the_next_revision(): void
    {
        $editor = $this->editorWithDraft("# Design\nThe new text.");

        $this->close($editor);

        $document = Document::query()->sole();
        $this->assertTrue($document->open_draft->isEmpty());
        $this->assertSame(2, $document->currentRevision->number);
    }

    public function test_a_draft_that_cannot_be_saved_is_kept_for_recovery(): void
    {
        $editor = $this->editorWithDraft(self::INVALID_TABLE);

        $this->close($editor);

        $this->assertSame(1, RetainedDraft::query()->count());
        $this->assertTrue(Document::query()->sole()->open_draft->isEmpty());
    }

    public function test_a_session_that_held_no_draft_changes_nothing(): void
    {
        $editor = $this->journal->owner()->signedStart('Document editor', 'writing-subagent');

        $this->close($editor);

        $this->assertSame(0, Document::query()->count());
    }

    /**
     * A writing agent that opened a document and left an edit in its draft.
     */
    private function editorWithDraft(string $section): TestStart
    {
        $editor = $this->journal->owner()->signedStart('Document editor', 'writing-subagent');
        $this->journal->actAsAgentIds($editor->agent->id, $editor->session->id);
        $creation = new CreateDocumentCommand('Design', 'The plan.', "# Design\nText.", TestProjectFactory::local()->id);
        $document = $this->journal->run($creation)->get();
        $opened = $this->journal->run(new OpenDocumentCommand($document->id, 1))->get();
        $target = new DraftTarget($document->id, $opened->token, $opened->version);
        $this->journal->run(new EditDocumentCommand($target, new SectionEdit('1', $section)));

        return $editor;
    }

    private function close(TestStart $editor): void
    {
        $this->journal->asSystem(new CloseEndedSessionDraftCommand($editor->agent->id, $editor->session->id));
    }
}
