<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Machinery\Chat;

use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use App\Models\Access\User;
use App\Models\Agents\Agent;
use App\Support\ActorReference;
use App\Support\Command;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Models\DockPlacement;
use Domain\Chat\Support\DockRequests;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Domain\Chat\Values\DockResult;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Models\Document;
use Domain\Documents\Tests\TestCase;
use Domain\Documents\Values\CreatedRecord;
use Illuminate\Support\Str;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\TestProjects;

/**
 * A docked document's placement carries the document's project, and a dock read under one project shows only that
 * project's placements.
 */
#[TestsMachinery(DockPlacement::class)]
final class DockedDocumentProjectTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = [
        'dock_placements',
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

        $this->journal->fixtures(ChatFixtures::class)->pairChat(
            ActorReference::of($this->owner),
            ActorReference::ofClass(Agent::class, $agentId),
        );

        $this->journal->actAsUserId($this->owner->id);
        $this->conversationId = $this->app->make(DockRequests::class)->inboxWith($agentId)->id;
    }

    public function test_a_placement_carries_its_documents_project_and_a_dock_under_one_project_shows_only_its_own(): void
    {
        $this->journal->project('B');
        $local = $this->runKeyed($this->dockOf($this->documentIn(TestProjects::local()->id, 'Local')));
        $inB = $this->runKeyed($this->dockOf($this->documentIn($this->journal->projectCalled('B')->id, 'Elsewhere')));

        $this->assertSame(
            [TestProjects::local()->id, $this->journal->projectCalled('B')->id],
            [
                DockPlacement::query()->findOrFail($local->placementId)->project_id,
                DockPlacement::query()->findOrFail($inB->placementId)->project_id,
            ],
        );

        $this->journal->selectProject('B');
        $this->assertSame(1, DockPlacement::query()->count());
        $this->assertTrue(DockPlacement::query()->whereKey($inB->placementId)->exists());
    }

    private function documentIn(string $projectId, string $title): CreatedRecord
    {
        return $this->journal->asOwner(new CreateDocumentCommand($title, 'What it holds', "# {$title}\nText.", $projectId));
    }

    private function dockOf(CreatedRecord $document): DockSourceCommand
    {
        return new DockSourceCommand($this->conversationId, Document::linkType(), $document->id);
    }

    /**
     * @param  Command<DockResult>  $command
     */
    private function runKeyed(Command $command): DockResult
    {
        $this->journal->actAsUserId($this->owner->id);

        return $this->app->make(RequestKey::class)->within(
            (string) Str::ulid(),
            fn () => $this->app->make(CommandBus::class)->run($command),
        );
    }
}
