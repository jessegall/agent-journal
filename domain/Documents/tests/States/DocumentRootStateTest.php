<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\States;

use App\Bus\Contracts\CommandBus;
use App\States\Contracts\StateBuilder;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Support\States\DocumentRootState;
use Domain\Documents\Support\States\StartPayloads\DocumentEditStart;
use Domain\Documents\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsState;
use Tests\Deprecated\Support\Seeding\StateHandle;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * An agent's draft goes on its stack, and a user's draft keeps no state.
 */
#[TestsState(DocumentRootState::class)]
final class DocumentRootStateTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'document_closes',
        'document_drafts',
        'document_revisions',
        'documents',
        'number_groups',
    ];

    public function test_an_agent_draft_goes_on_its_stack(): void
    {
        $this->journal->owner()->agent('Writer');
        $localId = TestProjectFactory::local()->id;
        $bus = $this->app->make(CommandBus::class);
        $bus->run(new CreateDocumentCommand('Design', 'What we build', "Text\n", $localId));
        $this->journal->actAs('Writer')->run(new OpenDocumentCommand('1'));
        $draft = DocumentDraft::query()->sole();

        $editing = $this->app->make(StateBuilder::class)->make(new DocumentEditStart($draft->id, 1, 1));
        $this->journal->stateOn('Writer', $editing, fn (StateHandle $state) => $state);
    }
}
