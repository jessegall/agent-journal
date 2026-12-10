<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Drivers\Hooks\Enums\ReplyType;
use App\States\Contracts\StateBuilder;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Contracts\Drafts\DraftSource;
use Domain\Documents\Enums\EditingStatus;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Support\States\StartPayloads\DocumentEditStart;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\Assertions\StateAssert;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * An open starts a draft at version one and opening again returns the same draft; another user is refused naming
 * the holder, who cannot open a second document.
 */
#[TestsCommand(OpenDocumentCommand::class)]
final class OpenDocumentTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * The bus commits these commands for real, so these tables are emptied around each test.
     */
    private const array TABLES = [
        'document_closes',
        'document_drafts',
        'reports',
        'document_revisions',
        'documents',
        'number_groups',
        'agent_stacks',
        'shell_receipts',
        'agents',
        'agent_sessions',
        'users',
        'inboxes',
        'inbox_members',
        'session_tokens',
        'settings_records',
    ];

    private const string BODY = <<<'TEXT'
    # Goal
    Ship it.

    ## Steps
    One.

    ## Risks
    None.

    TEXT;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->actAsUserId(TestId::of(1));
        $this->bus()->run(new CreateDocumentCommand('Design', 'What we build', self::BODY, TestProjectFactory::local()->id));
    }

    public function test_an_open_starts_at_version_one_and_opening_again_returns_the_same_draft(): void
    {
        $opened = $this->bus()->run(new OpenDocumentCommand('1'))->get();
        $again = $this->bus()->run(new OpenDocumentCommand('1'))->get();

        $this->assertSame([1, 1], [$opened->version, $opened->baseRevisionNumber]);

        $this->assertSame($opened->token, $again->token);

        $actual = array_map(fn (string $line) => explode(' ', $line, 2), $opened->outline);
        $this->assertSame(
            [['1', 'Goal'], ['2', 'Steps'], ['3', 'Risks']],
            $actual,
        );
    }

    public function test_an_agents_open_puts_its_draft_on_its_stack(): void
    {
        $this->journal->owner()->agent('Writer')->actAs('Writer');

        $opened = $this->bus()->run(new OpenDocumentCommand('1'))->get();
        $draft = DocumentDraft::query()->ofDocument(Document::query()->numberedInJournal(1)->sole()->id)->withToken($opened->token)->sole();
        $editing = $this->app->make(StateBuilder::class)->make(new DocumentEditStart($draft->id, 1, 1));

        $this->journal->stateOn('Writer', $editing, fn (StateHandle $state) => $state
            ->stop(fn (StateAssert $validation) => $validation->replies(ReplyType::Deny)));
    }

    public function test_another_user_is_refused_naming_the_holder_who_cannot_open_a_second_document(): void
    {
        $this->bus()->run(new CreateDocumentCommand('Notes', 'What we saw', "Text\n", TestProjectFactory::local()->id));
        $this->bus()->run(new OpenDocumentCommand('1'));

        try {
            $this->bus()->run(new OpenDocumentCommand('2'));
            $this->fail('A second draft for one editor was opened.');
        } catch (DraftHeld $held) {
            $this->assertSame(DraftHeld::elsewhere(1)->getMessage(), $held->getMessage());
        }

        $this->journal->actAsUserId(TestId::of(2));
        $this->expectException(DraftHeld::class);
        $this->expectExceptionMessage(TestId::of(1));
        $this->bus()->run(new OpenDocumentCommand('1'));
    }

    public function test_a_second_request_in_the_same_worker_sees_no_draft_text_of_the_first(): void
    {
        $this->bus()->run(new OpenDocumentCommand('1'));
        $this->assertSame(EditingStatus::HeldByViewer, $this->app->make(DraftSource::class)->stateOf(1)->status);

        $this->app->forgetScopedInstances();
        $this->journal->actAsUserId(TestId::of(2));

        $state = $this->app->make(DraftSource::class)->stateOf(1);
        $this->assertSame(EditingStatus::Held, $state->status);
        $this->assertNotSame(TestId::of(2), Document::query()->sole()->creator_id);
    }

    private function bus(): CommandBus
    {
        return $this->app->make(CommandBus::class);
    }
}
