<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Models\User;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Dto\ReportedFinding;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Contracts\WorkingProjectReader;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsAgentProjects;
use Domain\Projects\Tests\Support\SeedsLinks;
use Tests\Support\Attributes\WritesRecords;

/**
 * A journal whose signed-in owner has plugins from the imports folder and a project with a folder an agent works in.
 */
trait SeedsPluginPages
{
    use SeedsAgentProjects;
    use SeedsImportedReleases;
    use SeedsInbox;
    use SeedsLinks;

    protected User $owner;

    /**
     * Signs in an owner of the journal and points the plugins at a temporary folder.
     */
    protected function useSignedInOwner(): void
    {
        $this->useImportFolders();

        $this->owner = $this->journalOwner()->fresh();

        $this->signIn($this->owner);
    }

    /**
     * The user acts in the browser from now on.
     */
    protected function signIn(User $user): void
    {
        $this->actingAs($user);

        $this->current()->actAs($user);
    }

    /**
     * A project with its own folder checked out by an agent, so a plugin can be switched on for it.
     */
    protected function projectWithCheckout(): Project
    {
        $project = $this->readyProject();

        $this->agentWithProjects($project);

        return $project;
    }

    /**
     * A chat of the owner whose agent works in the project of the choice.
     */
    protected function chatInProjectOf(ProjectPluginResource $choice): InboxResource
    {
        $agent = $this->newActor();
        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturnCallback(
            static fn (string $actorId): Option => Option::when(
                $actorId === $agent->actorId(),
                static fn (): string => $choice->projectId,
            ),
        );

        $working->method('projectsOf')->willReturnCallback(
            static fn (array $actorIds): array => array_intersect_key(
                [$agent->actorId() => $choice->projectId],
                array_flip($actorIds),
            ),
        );

        // Bound, as an instance would be forgotten with the shared services of the request before.
        $this->app->bind(WorkingProjectReader::class, static fn (): WorkingProjectReader => $working);

        return $this->inboxWith($this->owner, $agent);
    }

    /**
     * A project of the owner that is linked to a folder on their machine.
     */
    protected function projectInFolder(): Project
    {
        [$project, $code] = $this->waitingProject($this->owner);

        $this->sendReport($project, $code);

        return $project;
    }

    /**
     * A project of the owner that is linked to a folder on their machine and has a checkout as well.
     */
    protected function linkedProjectWithCheckout(): Project
    {
        $project = $this->projectWithCheckout();

        $this->dispatch(new CreateProjectLinkCommand($project->id));

        $this->sendReport($project, $this->linkOf($project)->oneTimeCode()->get());

        return $project;
    }

    /**
     * The release switched on for the project in its first checkout.
     */
    protected function switchedOnFor(Project $project, PluginReleaseResource $release): ProjectPluginResource
    {
        $checkout = $project->workingCheckouts()->firstOrFail();
        $checkoutId = new Some($checkout->id);
        $command = new SwitchPluginOnCommand($release->pluginId, $release->id, $project->id, 0, $checkoutId);

        return $this->asActor($this->owner, fn (): ProjectPluginResource => $this->dispatch($command));
    }

    /**
     * A check run of the choice, with what the values say of how it went.
     *
     * @param  ProjectPluginResource  $choice
     * @param  array<string, mixed>  $values
     * @param  list<array{rule: string, path: string, line: int, text?: string}>  $findings
     * @return PluginCheckRun
     */
    #[WritesRecords('a check in a state only a container with a checker brings it to')]
    protected function checkRunOf(ProjectPluginResource $choice, array $values = [], array $findings = []): PluginCheckRun
    {
        $stored = $this->storedChoice($choice);

        $run = $this->seedAsCommand(function () use ($stored): PluginCheckRun {
            $run = PluginCheckRun::createFor($stored, $this->owner->actorId(), RunReach::Project);

            $run->save();

            return $run;
        });

        $run->forceFill($values)->saveQuietly();

        $run->addFindings(array_map(static fn (array $finding): ReportedFinding => new ReportedFinding(...$finding), $findings));

        return $run;
    }

    /**
     * Checks that someone who does not own the journal does not find the address, nor what is posted to it.
     *
     * @param  list<string>  $read
     * @param  list<string>  $posted
     */
    protected function assertHiddenFromOthers(array $read, array $posted = []): void
    {
        $this->signIn($this->newActor());

        foreach ($read as $address) {
            $this->get($address)->assertNotFound();
        }

        foreach ($posted as $address) {
            $this->post($address)->assertNotFound();
        }
    }

    /**
     * Keeps the paths as the files the plugin last read in the project.
     *
     * @param  ProjectPluginResource  $choice
     * @param  list<string>  $paths
     */
    protected function readFiles(ProjectPluginResource $choice, array $paths): void
    {
        $this->seedAsCommand(fn () => $this->storedChoice($choice)->keepFiles($paths));
    }

    /**
     * The choice of the project as it is stored now.
     */
    protected function storedChoice(ProjectPluginResource $choice): ProjectPlugin
    {
        return Plugin::query()->findOrFail($choice->pluginId)->projectPlugins()->findOrFail($choice->id);
    }

    /**
     * Lets the owner of the project update the plugin of the project.
     */
    protected function allowProjectOwner(ProjectPluginResource $choice): void
    {
        $page = $this->get(route('plugins.projects.show', [$choice->pluginId, $choice->projectId]));

        $this->post($page->inertiaProps('choice.access.accessHref'), ['managersMayUpdate' => true])->assertRedirect();
    }

    /**
     * A project whose folder an agent of the user works in; the owner of the journal is signed in again after it.
     */
    protected function projectOwnedBy(User $user): Project
    {
        $this->signIn($user);

        $project = $this->projectWithCheckout();

        $this->signIn($this->owner);

        return $project;
    }
}
