<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use App\Engine\Extensions\Commands\FetchExtension\FetchExtensionCommand;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Engine\Extensions\Commands\StopExtensionInstall\StopExtensionInstallCommand;
use App\Engine\Extensions\Commands\UninstallExtension\UninstallExtensionCommand;
use App\Engine\Extensions\Data\FetchExtensionData;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Models\ExtensionVersion;
use App\Engine\Extensions\Models\PendingExtensionChange;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use Domain\Code\Tests\Support\SeedsCodeComments;
use Domain\Core\Agents\Commands\RecordCopySize\RecordCopySizeCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Integrations\Commands\CreateRepositoryPublication\CreateRepositoryPublicationCommand;
use Domain\Integrations\Commands\UpdateRepositoryPublication\UpdateRepositoryPublicationCommand;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Data\UpdateRepositoryPublicationData;
use Domain\Integrations\Enums\RepositoryPublicationStatus;
use Domain\Integrations\Enums\RepositoryVisibility;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\DeletePlugin\DeletePluginCommand;
use Domain\Plugins\Commands\SwitchPluginOff\SwitchPluginOffCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Tests\Support\SeedsImportedReleases;
use Domain\Projects\Commands\ChangeProjectCopy\ChangeProjectCopyCommand;
use Domain\Projects\Commands\CreateProjectLink\CreateProjectLinkCommand;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Commands\LinkProjectFolder\LinkProjectFolderCommand;
use Domain\Projects\Commands\RestoreProjectLeftover\RestoreProjectLeftoverCommand;
use Domain\Projects\Data\ChangeProjectCopyData;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Data\LinkProjectFolderData;
use Domain\Projects\Jobs\PrepareProjectRepository;
use Domain\Projects\Jobs\StorageJob;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectLeftover;
use Domain\Projects\Tests\Support\SeedsLinks;
use Generator;
use Illuminate\Support\Facades\Queue;

/**
 * Makes what happens to a project, what is installed in the journal and what is published happen.
 */
trait MakesProjectEvents
{
    use SeedsCodeComments;
    use SeedsImportedReleases;
    use SeedsLinks;

    /**
     * A comment is written on a project's file.
     *
     * @return Generator<int, string>
     */
    private function codeCommentEvents(PageEvent $event): Generator
    {
        $projectId = $event->idOf('project')->getOrCall($this->project(...));
        $chatId = $this->chatOf($event);

        $this->commentOn($projectId, $chatId, self::CODE_FILE, 1, 'A comment.');

        yield 'a comment is written on code';
    }

    /**
     * What a copy of the project takes along, and a link of the project, change.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function projectCopyEvents(PageEvent $event): Generator
    {
        $projectId = $event->idOf('project')->getOrCall($this->project(...));

        $this->dispatch(new ChangeProjectCopyCommand($projectId, new ChangeProjectCopyData(['.env'])));

        yield 'a copy of a project takes another file along';

        $this->dispatch(new CreateProjectLinkCommand($projectId));

        yield 'a project gets a link';
    }

    /**
     * A project that is deleted and put back.
     *
     * @return Generator<int, string>
     */
    private function projectLeftoverEvents(): Generator
    {
        $projectId = $this->project();

        $this->dispatch(new DeleteProjectCommand($projectId, DeleteProjectData::new()));

        yield 'a project is deleted';

        $leftoverId = ProjectLeftover::query()->orderByDesc('id')->value('id');

        $this->dispatch(new RestoreProjectLeftoverCommand($leftoverId));

        yield 'a project is put back';
    }

    /**
     * A plugin that is switched on and off for the project of the page, or for a new one with a linked folder.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function pluginChoiceEvents(PageEvent $event): Generator
    {
        $pageProject = $event->idOf('project');

        foreach ($pageProject as $onPage) {
            $this->linkFolderTo($onPage);
        }

        $projectId = $pageProject->getOrCall($this->projectWithLinkedFolder(...));

        $this->useImportFolders();

        $release = $this->stagedImport("1.0.{$this->made}");

        $this->dispatch(new ApprovePluginReleaseCommand($release->pluginId, $release->id, $release->digest));

        $this->dispatch(new SwitchPluginOnCommand($release->pluginId, $release->id, $projectId, 0, new None()));

        yield 'a plugin is switched on for a project';

        $this->dispatch(new SwitchPluginOffCommand($release->pluginId, $projectId, 1));

        yield 'a plugin is switched off for a project';
    }

    /**
     * Links a folder on a machine to the project.
     */
    private function linkFolderTo(string $projectId): void
    {
        $this->dispatch(new CreateProjectLinkCommand($projectId));

        $code = $this->linkOf(Project::query()->findOrFail($projectId))->oneTimeCode()->get();
        $data = LinkProjectFolderData::new($code, 'laptop', "/Users/someone/page-{$this->made}");

        $this->dispatch(new LinkProjectFolderCommand($projectId, $data));
    }

    /**
     * The id of a new project with a linked folder.
     */
    private function projectWithLinkedFolder(): string
    {
        [$project, $code] = $this->waitingProjectWithoutFolder($this->viewer());

        $data = LinkProjectFolderData::new($code, 'laptop', "/Users/someone/linked-{$this->made}");

        $this->dispatch(new LinkProjectFolderCommand($project->id, $data));

        return $project->id;
    }

    /**
     * A plugin that is deleted.
     *
     * @return Generator<int, string>
     */
    private function pluginRemovalEvents(): Generator
    {
        $this->useImportFolders();

        $release = $this->stagedImport("2.0.{$this->made}");

        $this->dispatch(new DeletePluginCommand($release->pluginId));

        yield 'a plugin is deleted';
    }

    /**
     * A repository that is published and made.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function repositoryPublicationEvents(PageEvent $event): Generator
    {
        // A project whose files are on a machine gets no repository, so one that starts its own is made.
        $projectId = $this->publishableProject()->id;

        // Its repository is prepared by a queued job, which the test runs itself; one that is kept for later is made here.
        $pushed = Queue::pushed(PrepareProjectRepository::class)->last();

        // The screens of an artifact made earlier run in a container of their own, which this job is not.
        $this->app->forgetInstance(ShortLivedContainerRunner::class);

        $this->app->call([$pushed ?? $this->preparationOf($projectId), 'handle']);

        $this->fakeGithub();

        $accountId = $this->connectedAccount($this->viewer())->id;
        $data = CreateRepositoryPublicationData::new('website', RepositoryVisibility::Private);
        $publication = $this->dispatch(new CreateRepositoryPublicationCommand($accountId, $projectId, $data));

        yield 'a repository is asked for';

        $madeData = UpdateRepositoryPublicationData::new(RepositoryPublicationStatus::Published, 'acme/website');

        $this->dispatch(new UpdateRepositoryPublicationCommand($publication->id, $madeData));

        yield 'a repository is made';
    }

    /**
     * The job that prepares the repository of the project.
     */
    private function preparationOf(string $projectId): StorageJob
    {
        $project = Project::query()->findOrFail($projectId);

        return $project->operations()->latest('id')->firstOrFail()->jobOf($project);
    }

    /**
     * A repository that is imported, and whose import fails.
     *
     * @return Generator<int, string>
     */
    private function repositoryImportEvents(): Generator
    {
        $this->fakeGithub();

        $this->agentsDisk();

        $account = $this->connectedAccount($this->viewer());
        $import = $this->imported($account->id, $this->importData());

        yield 'a repository is imported';

        $this->failImport($import);

        yield 'an import of a repository fails';
    }

    /**
     * The copy of an agent that gets another size.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function agentCopyEvents(PageEvent $event): Generator
    {
        $actorId = $this->agentActorIdOf($event);
        $agentId = Agent::query()->forActorIds([$actorId])->value('id');

        $this->dispatch(new RecordCopySizeCommand($agentId, new Some(500_000_000)));

        yield 'a copy of an agent gets another size';
    }

    /**
     * The files agents get, which are made again and compared.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function publicationEvents(PageEvent $event): Generator
    {
        $actorId = $this->agentActorIdOf($event);

        $this->dispatch(new PublishAgentFilesCommand([$actorId]));

        yield 'the files of an agent are made';

        $this->dispatch(new ComparePublicationCommand($actorId, str_repeat('b', 64)));

        yield 'the files of an agent are compared';
    }

    /**
     * A domain that is switched off, and one whose own page is open.
     *
     * @return Generator<int, string>
     */
    private function domainSwitchEvents(): Generator
    {
        $this->dispatch(new UpdateDomainSwitchCommand('scripts', UpdateDomainSwitchData::new(false)));

        yield 'a domain is switched off';

        $this->dispatch(new UpdateDomainSwitchCommand('machines', UpdateDomainSwitchData::new(false)));

        yield 'the machines are switched off';

        $this->dispatch(new UpdateDomainSwitchCommand('machines', UpdateDomainSwitchData::new(true)));

        yield 'the machines are switched on again';
    }

    /**
     * A version of an extension that is found, installed and removed.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function extensionEvents(PageEvent $event): Generator
    {
        $version = $this->keptVersion("made-{$this->made}");

        yield 'a version of an extension is found';

        // Another update may still stand, and a journal in development installs none.
        $this->endUpdate();

        config([
            'app.env' => 'testing',
            'journal.updates.host_updater' => true,
        ]);

        $second = $this->keptVersion("second-{$this->made}");

        $this->dispatch(new InstallExtensionCommand($second->id));

        yield 'an extension is asked to be installed';

        $this->dispatch(new StopExtensionInstallCommand(PendingExtensionChange::query()->orderByDesc('id')->value('id')));

        yield 'an install is stopped';

        $this->endUpdate();
        $this->installsList(["made-{$this->made}" => $version]);

        $this->dispatch(new UninstallExtensionCommand($version->extensionId, false, false));

        yield 'an extension is uninstalled';

        $this->endUpdate();

        config(['app.env' => 'local']);
    }

    /**
     * The version of the page is asked to be installed, and that install is stopped.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function extensionInstallEvents(PageEvent $event): Generator
    {
        $this->endUpdate();

        config([
            'app.env' => 'testing',
            'journal.updates.host_updater' => true,
        ]);

        $versionId = $event->idOf('version')->getOrCall(
            fn (): string => $this->keptVersion("asked-{$this->made}")->id,
        );

        $this->dispatch(new InstallExtensionCommand($versionId));

        yield 'the version is asked to be installed';

        $this->dispatch(new StopExtensionInstallCommand(PendingExtensionChange::query()->orderByDesc('id')->value('id')));

        yield 'the install of the version is stopped';

        $this->endUpdate();

        config(['app.env' => 'local']);
    }

    /**
     * A new version of the extension of the page is found.
     *
     * @param  PageEvent  $event
     * @return Generator<int, string>
     */
    private function extensionRecordEvents(PageEvent $event): Generator
    {
        $extensionId = $event->idOf('extension')->getOrCall(
            fn (): string => ExtensionVersion::query()->findOrFail($event->idOf('version')->get())->extension_id,
        );

        $this->keptVersion(Extension::query()->findOrFail($extensionId)->key, digest: "newer-{$this->made}");

        yield 'a new version of the extension is found';
    }

    /**
     * An extension that is looked up by its link.
     *
     * @return Generator<int, string>
     */
    private function extensionLookupEvents(): Generator
    {
        $data = new FetchExtensionData('https://github.com/acme/notes');

        $this->dispatch(new FetchExtensionCommand($data));

        yield 'an extension is looked up';
    }
}
