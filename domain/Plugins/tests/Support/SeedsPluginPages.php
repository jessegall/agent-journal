<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Models\User;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsAgentProjects;

/**
 * A journal whose signed-in owner has plugins from the imports folder and a project with a folder an agent works in.
 */
trait SeedsPluginPages
{
    use SeedsAgentProjects;
    use SeedsImportedReleases;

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
     * The release switched on for the project in its first checkout.
     */
    protected function switchedOnFor(Project $project, PluginReleaseResource $release): ProjectPluginResource
    {
        $checkout = $project->workingCheckouts()->firstOrFail();
        $command = new SwitchPluginOnCommand($release->pluginId, $release->id, $project->id, $checkout->id, 0);

        return $this->asActor($this->owner, fn (): ProjectPluginResource => $this->dispatch($command));
    }

    /**
     * A check run of the choice, with what the values say of how it went.
     *
     * @param  array<string, mixed>  $values
     */
    protected function checkRunOf(ProjectPluginResource $choice, array $values = []): PluginCheckRun
    {
        $stored = Plugin::query()->findOrFail($choice->pluginId)->projectPlugins()->findOrFail($choice->id);

        $run = $this->seedAsCommand(function () use ($stored): PluginCheckRun {
            $run = PluginCheckRun::queuedFor($stored, $this->owner->actorId());

            $run->save();

            return $run;
        });

        $run->forceFill($values)->saveQuietly();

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
}
