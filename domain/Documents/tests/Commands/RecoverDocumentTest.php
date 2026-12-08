<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Bus\Exceptions\CommandAdmissionRefused;
use App\Bus\Exceptions\CommandInputInvalid;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\EditDocument\EditDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\RecoverDocument\RecoverDocumentCommand;
use Domain\Documents\Contracts\Documents\DocumentSource;
use Domain\Documents\Data\DraftView;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Dtos\TextReplacement;
use Domain\Documents\Enums\CloseCause;
use Domain\Documents\Exceptions\DraftConflict;
use Domain\Documents\Models\DocumentClose;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Tests\TestCase;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestId;
use Tests\Support\TestProjectFactory;

/**
 * A user recovers an agent's draft and the revision keeps the agent as author; a blank reason is refused and the
 * draft stays held, and an agent cannot recover a draft.
 */
#[TestsCommand(RecoverDocumentCommand::class)]
final class RecoverDocumentTest extends TestCase
{
    use CommitsHookRecords;

    private const string SHIPPED_SOON = 'Ship it soon.';

    /**
     * The bus commits these commands for real, so these tables are emptied around each test.
     */
    private const array TABLES = [
        'record_settlements',
        'comments',
        'document_closes',
        'document_drafts',
        'reports',
        'document_revisions',
        'documents',
        'number_groups',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->actAsUserId(TestId::of(1));

        $this->bus()->run(new CreateDocumentCommand('Design', 'What we build', <<<'TEXT'
        # Goal
        Ship it.

        TEXT, TestProjectFactory::local()->id));
    }

    public function test_a_blank_recovery_reason_is_refused_and_the_draft_stays_held(): void
    {
        $this->journal->actAsAgentIds($this->journal->localAgentId('Nine'), TestId::of(90));
        $draft = $this->bus()->run(new OpenDocumentCommand('1'))->get();
        $this->journal->actAsUserId(TestId::of(1));

        $this->assertThrows(
            fn () => $this->bus()->run(new RecoverDocumentCommand($draft->target(), ' ')),
            CommandInputInvalid::class,
            'reason:',
        );

        $documentDraft = DocumentDraft::query()->count();
        $this->assertSame(1, $documentDraft);
    }

    public function test_a_user_recovers_an_agents_draft_and_the_revision_keeps_the_agent_as_author(): void
    {
        $reason = 'Agent gone.';
        $this->journal->actAsAgentIds($this->journal->localAgentId('Nine'), TestId::of(90));
        $draft = $this->bus()->run(new OpenDocumentCommand('1'))->get();
        $draft = $this->bus()->run(
            new EditDocumentCommand($draft->target(), new TextReplacement('Ship it.', self::SHIPPED_SOON)),
        )->get();

        $this->journal->actAsUserId(TestId::of(1));
        $editing = $this->documents()->inspect(1)->editing;
        $this->assertInstanceOf(DraftView::class, $editing->held);
        $this->assertSame(self::SHIPPED_SOON, trim(substr($editing->held->body, -14)));

        try {
            $this->bus()->run(new RecoverDocumentCommand(new DraftTarget('1', $draft->token, 1), $reason));
            $this->fail('A recovery on an old version was accepted.');
        } catch (DraftConflict) {
            $documentDraft = DocumentDraft::query()->count();
            $this->assertSame(1, $documentDraft);
        }

        $result = $this->bus()->run(new RecoverDocumentCommand($draft->target(), '  Agent gone.  '))->get();
        $close = DocumentClose::query()->sole();

        $this->assertSame([2, true], [$result->revisionNumber, $result->isPublished]);

        $this->assertSame($this->journal->localAgentId('Nine'), $this->documents()->revisions(1, 1)[1]->authorId);

        $this->assertSame(
            [CloseCause::Recovery, TestId::of(1), $reason],
            [$close->cause, $close->closer_id, $close->reason],
        );

        $this->assertSame(1, $this->bus()->run(new OpenDocumentCommand('1'))->get()->version);
    }

    public function test_an_agent_cannot_recover_a_draft(): void
    {
        $this->journal->actAsAgentIds($this->journal->localAgentId('Nine'), TestId::of(90));
        $this->expectException(CommandAdmissionRefused::class);

        $this->bus()->run(new RecoverDocumentCommand(new DraftTarget('1', 'any', 1), 'Mine now.'));
    }

    private function documents(): DocumentSource
    {
        return $this->app->make(DocumentSource::class);
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }
}
