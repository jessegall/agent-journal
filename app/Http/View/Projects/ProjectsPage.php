<?php

declare(strict_types=1);

namespace App\Http\View\Projects;

use App\Http\Requests\Connections\ProjectsRequest;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectLocationData;
use App\Projects\Values\WorkspacePlace;
use App\Settings\CoreSettings;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Projects page: every project the owner has, and the one shown read beside them, the first when none was chosen.
 */
#[TypeScript]
final class ProjectsPage extends Data
{
    /** @var list<ProjectData> */
    #[DataCollectionOf(ProjectData::class)]
    public readonly Lazy|array $projects;

    public readonly Lazy|ProjectReader|null $shown;

    // Where a project is linked: the Connected projects section of Settings.
    public readonly string $linkProjectUrl;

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
    ) {
        $this->linkProjectUrl = route('settings.settings', ['section' => $this->core->connectedProjects->key], false);
        $this->projects = Lazy::closure(fn () => $this->listed());
        $this->shown = Lazy::closure(fn () => $this->resolveShown());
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
