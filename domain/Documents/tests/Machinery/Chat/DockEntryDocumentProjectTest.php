<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Machinery\Chat;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Bus\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Support\DockRequestCheck;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\TestProjectFactory;

/**
 * A docked document's entry carries the document's project, and a dock read under one project shows only that
 * project's entries.
 */
#[TestsMachinery(DockEntry::class)]
final class DockEntryDocumentProjectTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'dock_entries',
        'links',
        'document_revisions',
        'documents',
        'number_groups',
    ];

    private User $owner;

    private string $conversationId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->journal->owner()->ownerUser();

        $agentId = $this->journal->idleAgent('Builder')
            ->startSession('Builder', 'Builder')
            ->sessionCalled('Builder')->agent_id;

        $this->journal->fixtures(ChatFixtureBuilder::class)->pairChat(
            ActorReference::of($this->owner),
            ActorReference::ofClass(Agent::class, $agentId),
        );

        $this->journal->actAsUserId($this->owner->id);
        $this->conversationId = $this->app->make(DockRequestCheck::class)->inboxWith($agentId)->id;
    }

    public function test_a_entry_carries_its_documents_project_and_a_dock_under_one_project_shows_only_alone(): void
    {
        $this->journal->project('B');
        $local = $this->runKeyed($this->dockOf($this->documentIn(TestProjectFactory::local()->id, 'Local')));
        $inB = $this->runKeyed($this->dockOf($this->documentIn($this->journal->projectCalled('B')->id, 'Elsewhere')));

        $this->assertSame(
            [TestProjectFactory::local()->id, $this->journal->projectCalled('B')->id],
            [
                DockEntry::query()->findOrFail($local->entryId)->project_id,
                DockEntry::query()->findOrFail($inB->entryId)->project_id,
            ],
        );

        $this->journal->selectProject('B');
        $this->assertSame(1, DockEntry::query()->count());
        $this->assertTrue(DockEntry::query()->whereKey($inB->entryId)->exists());
    }

    private function documentIn(string $projectId, string $title): CreatedRecord
    {
        return $this->journal->asOwner(new CreateDocumentCommand($title, 'What it holds', "# {$title}\nText.", $projectId))->get();
    }

    private function dockOf(CreatedRecord $document): DockSourceCommand
    {
        $source = Document::query()->withoutGlobalScopes()->findOrFail($document->id);

        return new DockSourceCommand($this->conversationId, $source);
    }

    /**
     * @param  Command<DockResult>  $command
     */
    private function runKeyed(Command $command): DockResult
    {
        $this->journal->actAsUserId($this->owner->id);

        return $this->app->make(RequestKey::class)->within(
            (string) Str::ulid(),
            fn () => $this->app->make(CommandBus::class)->run($command)->get(),
        );
    }
}
