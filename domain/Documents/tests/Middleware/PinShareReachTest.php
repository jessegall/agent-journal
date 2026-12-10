<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Middleware;

use App\Projects\Dtos\ProjectOwner;
use App\Records\Models\Link;
use App\Sharing\Commands\SaveSharePreview\SaveSharePreviewCommand;
use App\Sharing\Middleware\PinShareReach;
use App\Sharing\Support\SavedSharePreview;
use App\Sharing\Support\Share\ShareLinkedCandidate;
use App\Sharing\Support\Share\ShareRecordRegistry;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Models\Document;
use Tests\Fixtures\Domains\Binders\BinderPublication;
use Tests\Fixtures\Domains\Binders\BindersDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Sharing\FakeShareGateway;
use Tests\Deprecated\Support\Sharing\RegistersShareDomains;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\TestCase;

/**
 * A share command runs in the projects its root reaches, whatever the owner selected: a preview of a global root made
 * while every project is selected finds the global documents linked to it and leaves out a project's own.
 */
#[TestsMiddleware(PinShareReach::class)]
final class PinShareReachTest extends TestCase
{
    use RefreshHookDatabase;
    use RegistersShareDomains;

    /**
     * Documents, whose records the share holds.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    public function test_a_preview_of_a_global_root_keeps_to_global_records_whatever_the_owner_selected(): void
    {
        $this->registerShareDomain(BindersDomain::class);
        $this->app->make(ShareRecordRegistry::class)->validateRelations();
        $this->app->instance(BinderPublication::class, new BinderPublication());
        $this->journal->owner();
        $work = $this->journal->createProject('Work');
        $configuration = $this->journal->gatewayRevision(FakeShareGateway::settings());
        $root = TestActorFactory::record('binders.binder', 1);
        $global = $this->document('Notes', ProjectOwner::GLOBAL_KEY);
        $local = $this->document('Budget', $work->id);
        $this->linkToRoot($root, $global, ProjectOwner::global());
        $this->linkToRoot($root, $local, ProjectOwner::forProject($work->id));

        $this->journal->inAllProjects();
        $command = new SaveSharePreviewCommand($root, [], $configuration->id);
        $preview = $this->journal->asOwner($command)->get();

        $this->assertInstanceOf(SavedSharePreview::class, $preview);
        $found = array_map(self::recordIdOf(...), $preview->candidates->linked);
        $this->assertContains($global->id, $found);
        $this->assertNotContains($local->id, $found);
    }

    private function document(string $title, string $projectId): RecordIdentity
    {
        $created = $this->journal->asOwner(new CreateDocumentCommand($title, 'What we build', "Text\n", $projectId))->get();

        return new RecordIdentity(Document::linkType(), $created->id);
    }

    /**
     * The binder fixture is no journal model, so its link is written as the binder domain writes it.
     */
    private function linkToRoot(RecordIdentity $root, RecordIdentity $document, ProjectOwner $owner): void
    {
        Link::create($root->type, $root->id, $document->type, $document->id, $owner);
    }

    private static function recordIdOf(ShareLinkedCandidate $candidate): string
    {
        return $candidate->card->record->id;
    }
}
