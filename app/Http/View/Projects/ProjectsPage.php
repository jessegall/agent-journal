<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Connections\ConnectedProjects;
use App\Connections\Exceptions\ServerOriginInvalid;
use App\Http\Requests\Connections\ConnectProjectRequest;
use App\Http\Requests\Connections\ProjectsRequest;
use App\Http\View\Settings\SettingRowView;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectLocationData;
use App\Projects\Values\WorkspacePlace;
use App\Settings\Contracts\SettingsCatalogue;
use App\Settings\CoreSettings;
use App\Settings\Data\SettingData;
use App\Settings\Data\SettingGroupData;
use App\Settings\SettingRegistry;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Projects page: every project the owner has, and the one shown read beside them, the first when none was chosen;
 * at its link address, the connected projects and the switch for other machines beside them instead.
 */
#[TypeScript]
final class ProjectsPage extends Data
{
    /** @var list<ProjectData> */
    #[DataCollectionOf(ProjectData::class)]
    public readonly Lazy|array $projects;

    public readonly Lazy|ProjectReader|null $shown;

    /**
     * The connected projects at the link address, or why they cannot be read; left out at the list's own address.
     */
    public readonly Lazy|ConnectionsView|Optional $connections;

    /**
     * The switch for projects on other machines at the link address; left out at the list's own address.
     */
    public readonly Lazy|RemoteProjectsSwitch|Optional $remoteProjects;

    /** @var list<ProjectData>|null */
    #[Hidden]
    private array|null $listed = null;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ProjectDirectory::class)]
        public readonly ProjectDirectory $directory,
        #[Hidden, FromContainer(ProjectsRequest::class)]
        public readonly ProjectsRequest $request,
        #[Hidden, FromContainer(CoreSettings::class)]
        public readonly CoreSettings $core,
        #[Hidden, FromContainer(ConnectedProjects::class)]
        public readonly ConnectedProjects $connected,
        #[Hidden, FromContainer(ConnectProjectRequest::class)]
        public readonly ConnectProjectRequest $connectRequest,
        #[Hidden, FromContainer(SettingsCatalogue::class)]
        public readonly SettingsCatalogue $settings,
        // Whether the page is at its link address, where a project is linked.
        #[Hidden]
        public readonly bool $isLinking = false,
    ) {
        $this->projects = Lazy::closure(fn () => $this->listed());
        $this->shown = Lazy::closure(fn () => $this->isLinking ? null : $this->resolveShown());

        $this->connections = $this->isLinking
            ? Lazy::closure(fn () => $this->resolveConnections())
            : Optional::create();

        $this->remoteProjects = $this->isLinking
            ? Lazy::closure(fn () => $this->resolveRemoteProjects())
            : Optional::create();
    }

    // ----------[ Resolvers ]----------

    private function resolveShown(): ProjectReader|null
    {
        $projects = $this->listed();
        $shownId = $this->request->shown() ?? ($projects[0]->id ?? null);
        $project = array_find($projects, fn (ProjectData $listed) => $listed->id === $shownId);

        if ($project === null) {
            return null;
        }

        $assigned = Agent::findListedInProject($project->id, $this->request->assignedPage());
        $others = Agent::findListedOutsideProject($project->id, $this->request->otherPage());

        $changes = AgentProjectChange::findLatestOfAgents(array_map(
            fn (Agent $agent) => $agent->id,
            [...$assigned->items(), ...$others->items()],
        ));

        $places = $this->directory->locationsOfProject($project->id);

        return new ProjectReader(
            $project,
            ProjectAgentList::inProject($assigned, $changes, $project->id),
            ProjectAgentList::fromPage($others, $changes),
            $this->placeChoices($places->locations),
            $places->nextCursor !== null,
        );
    }

    private function resolveConnections(): ConnectionsView
    {
        try {
            return ConnectionsView::from([
                'projects' => $this->connected->read(
                    $this->connectRequest->cursors(),
                    $this->connectRequest->repositoryQuery(),
                ),
            ]);
        } catch (ServerOriginInvalid $invalid) {
            return ConnectionsView::from(['refusal' => $invalid->getMessage()]);
        }
    }

    private function resolveRemoteProjects(): RemoteProjectsSwitch
    {
        $core = $this->settings->owner(SettingRegistry::CORE);
        $key = $this->core->remoteProjects->key;

        $setting = array_find(
            array_merge(...array_map(fn (SettingGroupData $group) => $group->settings, $core->groups)),
            fn (SettingData $each) => $each->identity->key === $key,
        );

        return RemoteProjectsSwitch::from([
            'owner' => $core->owner,
            'group' => $this->core->connectedProjects->key,
            'revision' => $core->revision,
            'key' => $key,
            'isOn' => $setting !== null && SettingRowView::fromSetting($setting)->text === '1',
        ]);
    }

    /**
     * @return list<ProjectData>
     */
    private function listed(): array
    {
        return $this->listed ??= $this->directory->listed();
    }

    /**
     * @param  list<ProjectLocationData>  $locations
     * @return list<PlaceChoice>
     */
    private function placeChoices(array $locations): array
    {
        $choices = [];

        foreach ($locations as $location) {
            if (! $location->isUsable()) {
                continue;
            }

            foreach ($location->modes as $mode) {
                $choices[] = new PlaceChoice(
                    WorkspacePlace::ofLocation($location, $mode)->key(),
                    $location->labelFor($mode),
                );
            }
        }

        return $choices;
    }
}
