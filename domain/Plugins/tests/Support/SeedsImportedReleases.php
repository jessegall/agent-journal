<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Models\User;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\ChangeProjectPluginSettings\ChangeProjectPluginSettingsCommand;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Commands\SwitchPluginOn\SwitchPluginOnCommand;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Resources\PluginReleaseResource;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\MockObject\Runtime\PropertyHook;

/**
 * Stages releases of one plugin from folders in a temporary imports folder, approves them as an owner and switches
 * them on for projects whose owner the test names; every release and project lives in that folder and goes with it.
 */
trait SeedsImportedReleases
{
    /**
     * The key of the plugin every imported release belongs to.
     */
    private const string IMPORTED_KEY = 'imported';

    /**
     * What every imported release says of its checker, unless a test names another.
     */
    private const array CHECKER = [
        'key' => 'line-counter',
        'files' => ['**'],
    ];

    protected string $importsRoot;

    /**
     * Points the releases and imports folders at a new temporary folder.
     */
    protected function useImportFolders(): void
    {
        $this->importsRoot = sys_get_temp_dir().'/plugin-imports-'.Str::random(8);

        config([
            'plugins.releases_folder' => "{$this->importsRoot}/releases",
            'plugins.imports_folder' => "{$this->importsRoot}/imports",
        ]);
    }

    /**
     * Uses temporary folders, and has every project found belong to the owner given and linked to a folder.
     */
    protected function useImportedReleases(string $projectOwnerId): void
    {
        $this->useImportFolders();

        $project = $this->createStub(ProjectContract::class);

        $project->method(PropertyHook::get('actorId'))->willReturn($projectOwnerId);
        $project->method('linkedFolder')->willReturn(new Some('/Users/someone/journal'));
        $project->method('repositoryAddress')->willReturn(new None());

        $projects = $this->createStub(ProjectsApi::class);

        $projects->method('findMany')->willReturn(new Collection([$project]));
        $projects->method('exists')->willReturn(true);
        $projects->method('findById')->willReturn(new Some($project));

        $this->app->instance(ProjectsApi::class, $projects);
    }

    /**
     * Removes the temporary folder.
     */
    protected function forgetImportedReleases(): void
    {
        new Filesystem()->deleteDirectory($this->importsRoot);
    }

    /**
     * A user who owns the journal.
     */
    protected function journalOwner(): User
    {
        return $this->makeOwner($this->newActor());
    }

    /**
     * The approved release of the version, with the permissions, checks and settings in its manifest.
     *
     * @param  User  $owner
     * @param  string  $version
     * @param  list<string>  $permissions
     * @param  array<string, mixed>  $fields  more fields of the manifest, such as checks or settings
     * @return PluginReleaseResource
     */
    protected function approvedImport(
        User $owner,
        string $version,
        array $permissions,
        array $fields = [],
    ): PluginReleaseResource {
        return $this->asActor($owner, function () use ($version, $permissions, $fields): PluginReleaseResource {
            $staged = $this->stagedImport($version, $permissions, $fields);

            return $this->dispatch(new ApprovePluginReleaseCommand($staged->pluginId, $staged->id, $staged->digest));
        });
    }

    /**
     * The release of the version as the acting owner stages it, not yet approved.
     *
     * @param  string  $version
     * @param  list<string>  $permissions
     * @param  array<string, mixed>  $fields
     * @return PluginReleaseResource
     */
    protected function stagedImport(
        string $version,
        array $permissions = ['project.read'],
        array $fields = [],
    ): PluginReleaseResource {
        $this->importFolder($version, $permissions, $fields);

        $data = StagePluginReleaseData::new(PluginSourceType::Folder, $version);

        return $this->dispatch(new StagePluginReleaseCommand($data));
    }

    /**
     * Puts the package of the version in the imports folder, in a folder named after it.
     *
     * @param  string  $version
     * @param  list<string>  $permissions
     * @param  array<string, mixed>  $fields
     */
    protected function importFolder(string $version, array $permissions = ['project.read'], array $fields = []): void
    {
        $folder = "{$this->importsRoot}/imports/{$version}";
        $disk = new Filesystem();

        $manifest = [
            'key' => self::IMPORTED_KEY,
            'version' => $version,
            'manifestVersion' => 1,
            'protocolVersion' => 1,
            'files' => ['skills/imported.md'],
            'permissions' => $permissions,
            'checker' => self::CHECKER,
            ...$fields,
        ];

        $disk->ensureDirectoryExists("{$folder}/skills");

        $disk->put("{$folder}/manifest.json", (string) json_encode($manifest));
        $disk->put("{$folder}/skills/imported.md", "The skill of {$version}");
    }

    /**
     * The release switched on by the owner for the project in its checkout.
     */
    protected function switchedOn(User $owner, PluginReleaseResource $release, string $projectId): ProjectPluginResource
    {
        return $this->switchedOnIn($owner, $release, $projectId, new Some(strtoupper((string) Str::ulid())));
    }

    /**
     * The release switched on by the owner for the project in the checkout, or in its linked folder without one.
     *
     * @param  User  $owner
     * @param  PluginReleaseResource  $release
     * @param  string  $projectId
     * @param  Option<string>  $checkoutId
     * @return ProjectPluginResource
     */
    protected function switchedOnIn(
        User $owner,
        PluginReleaseResource $release,
        string $projectId,
        Option $checkoutId,
    ): ProjectPluginResource {
        $command = new SwitchPluginOnCommand($release->pluginId, $release->id, $projectId, 0, $checkoutId);

        return $this->asActor($owner, fn (): ProjectPluginResource => $this->dispatch($command));
    }

    /**
     * The choice after the owner narrowed its checks to the patterns and set when they run.
     *
     * @param  User  $owner
     * @param  ProjectPluginResource  $choice
     * @param  list<string>  $patterns
     * @param  CheckRuns  $runs
     * @return ProjectPluginResource
     */
    protected function choiceWithSettings(
        User $owner,
        ProjectPluginResource $choice,
        array $patterns,
        CheckRuns $runs,
    ): ProjectPluginResource {
        $data = UpdateProjectPluginSettingsData::new([], $patterns, $runs, $choice->grantRevision);
        $command = new ChangeProjectPluginSettingsCommand($choice->pluginId, $choice->id, $data);

        return $this->asActor($owner, fn (): ProjectPluginResource => $this->dispatch($command));
    }

    /**
     * Lets every agent work in the project.
     */
    protected function workInProject(string $projectId): void
    {
        $working = $this->createStub(WorkingProjectReader::class);

        $working->method('projectOf')->willReturn(new Some($projectId));
        $working->method('checkoutOf')->willReturn(new None());

        $this->app->instance(WorkingProjectReader::class, $working);
    }
}
