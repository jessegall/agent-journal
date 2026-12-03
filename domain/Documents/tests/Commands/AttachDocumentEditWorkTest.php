<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\States\Contracts\StateBuilder;
use Domain\Documents\Commands\AttachDocumentEditWork\AttachDocumentEditWorkCommand;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Support\States\StartPayloads\DocumentEditStart;
use Domain\Documents\Tests\TestCase;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;
use Tests\Support\TestProjects;

/**
 * An agent's draft goes on its stack, and a user's draft keeps no state.
 */
#[TestsCommand(AttachDocumentEditWorkCommand::class)]
final class AttachDocumentEditWorkTest extends TestCase
{
    use CommitsHookRows;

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
        $localId = TestProjects::local()->id;
        $bus = $this->app->make(CommandBus::class);
        $bus->run(new CreateDocumentCommand('Design', 'What we build', "Text\n", $localId));
        $bus->run(new OpenDocumentCommand('1'));
        $draft = DocumentDraft::query()->sole();
        $writer = $this->journal->actorCalled('Writer');
        $owner = $this->journal->actorCalled('Owner');

        $this->journal->run(new AttachDocumentEditWorkCommand($draft->id, 1, 1, $owner));
        $this->journal->run(new AttachDocumentEditWorkCommand($draft->id, 1, 1, $writer));

        $editing = $this->app->make(StateBuilder::class)->make(new DocumentEditStart($draft->id, 1, 1));
        $this->journal->stateOn('Writer', $editing, fn (StateHandle $state) => $state);
    }
}
