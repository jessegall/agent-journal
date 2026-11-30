<?php

declare(strict_types=1);

namespace App\Http\Pages\Projects;

use App\Agents\Enums\ProjectAccessSetting;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Action\LayoutActionData;
use App\Http\Components\Box\Enums\BoxStyle;
use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Collection\LayoutRowData;
use App\Http\Components\Component\Component;
use App\Http\Components\Detail\DetailPage;
use App\Http\Components\Detail\LayoutBackData;
use App\Http\Components\Field\Enums\FieldStyle;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Field\LayoutFieldData;
use App\Http\Components\Form\Enums\FormStyle;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Form\LayoutFormData;
use App\Http\Components\Layout\LayoutTree;
use App\Http\Components\List\EmptyListState;
use App\Http\Components\List\ListPage;
use App\Http\Components\List\ListPaging;
use App\Http\Components\Settings\SettingsGroup;
use App\Http\Components\Settings\SettingsRow;
use App\Http\Components\Settings\SettingsRowFields;
use App\Http\Pages\Page;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectLocationData;
use App\Projects\Values\WorkspacePlace;
use App\Settings\Enums\ActionMethod;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class ProjectsIndex extends Page
{
    private const string CONSEQUENCES = 'A running session ends. Tasks and plans it holds in the project it leaves '
        .'are released. Its memories go with it.';

    private const string ADDITION = 'It keeps its other projects. A running session gets the project once it ends.';

    public function __construct(private ProjectDirectory $projects) {}

    public function of(string $shown, int $assignedPage, int $otherPage): LayoutTree
    {
        $projects = $this->projects->listed();
        $chosenId = $shown === '' && $projects !== [] ? $projects[0]->id : $shown;
        $reader = [];

        foreach ($projects as $project) {
            if ($project->id === $chosenId) {
                $reader = [$this->readerOf($project, $assignedPage, $otherPage)];

                break;
            }
        }

        return ListPage::build()
            ->title('Projects')
            ->rows($projects, fn (ProjectData $project) => LayoutRowData::build()
                ->key($project->id)
                ->label($project->label)
                ->query(['shown' => $project->id, 'assignedPage' => '1', 'otherPage' => '1'])
                ->isCurrent($project->id === $chosenId)
                ->finish())
            ->empty(EmptyListState::build()
                ->title('No projects')
                ->detail('Link a project to give it agents.')
                ->icon('folder')
                ->actions([])
                ->fillsPage(true)
                ->finish())
            ->withReader(
                LayoutBackData::build()->href(route('connections.projects', [], false))->label('Projects')->finish(),
                ...$reader,
            )
            ->finish();
    }

    private function readerOf(ProjectData $project, int $assignedPage, int $otherPage): Component
    {
        $places = $this->projects->locationsOfProject($project->id);
        $place = $this->placeField($places->locations);
        $assigned = Agent::findListedInProject($project->id, $assignedPage);
        $others = Agent::findListedOutsideProject($project->id, $otherPage);

        $agents = [
            ...$assigned->items(),
            ...$others->items(),
        ];

        $changes = AgentProjectChange::findLatestOfAgents(array_map(fn (Agent $agent) => $agent->id, $agents));

        $assignedRows = array_map(fn (Agent $agent) => $this->agentRow($agent, $changes[$agent->id] ?? null)
            ->control($this->form($agent, $project))
            ->finish(), $assigned->items());

        $otherRows = $place === null ? [] : array_map(
            fn (Agent $agent) => $this->agentRow($agent, $changes[$agent->id] ?? null)
                ->control($this->form($agent, $project, $place))
                ->finish(),
            $others->items(),
        );

        $assignmentHelp = $otherRows === [] ? 'There are no other agents to assign.' : null;

        if ($place === null) {
            $assignmentHelp = 'This project has no place an agent can work in now.';
        }

        if ($places->nextCursor !== null) {
            $assignmentHelp = trim(($assignmentHelp ?? '').' Only the first 100 places are shown. Use the agent’s Project menu to search all places.');
        }

        $otherPaging = [];

        if ($place !== null) {
            $otherPaging = $this->paging($others, 'otherPage');
        }

        return DetailPage::build()
            ->title($project->label)
            ->finish()
            ->withStanding(...[
                SettingsGroup::build()
                    ->key('assigned')
                    ->title('Agents in this project')
                    ->help($assignedRows === [] ? 'No agent works in this project.' : null)
                    ->finish()->withRows(...$assignedRows)->part(),
                ...$this->paging($assigned, 'assignedPage'),
                SettingsGroup::build()
                    ->key('outside')
                    ->title('Assign an agent')
                    ->help($assignmentHelp)
                    ->finish()->withRows(...$otherRows)->part(),
                ...$otherPaging,
            ])
            ->part();
    }

    private function agentRow(Agent $agent, AgentProjectChange|null $change): SettingsRowFields
    {
        $project = $agent->project?->label;

        return SettingsRow::build()
            ->key("agent-{$agent->id}")
            ->label($agent->name)
            ->help($change?->waitingLine() ?? $project ?? 'No project');
    }

    /**
     * @param  LengthAwarePaginator<int, Agent>  $page
     * @return list<Component>
     */
    private function paging(LengthAwarePaginator $page, string $parameter): array
    {
        $paging = new ListPaging($page->currentPage(), $page->lastPage(), null, parameter: $parameter);

        $parts = $paging->parts();

        if ($parts === []) {
            return [];
        }

        return [LayoutBox::build()
            ->key($parameter)
            ->style(BoxStyle::Row)
            ->children(...$parts)
            ->finish()];
    }

    /**
     * @param  list<ProjectLocationData>  $places
     */
    private function placeField(array $places): Component|null
    {
        $keys = [''];
        $labels = ['Choose a place'];

        foreach ($places as $place) {
            if (! $place->isUsable()) {
                continue;
            }

            foreach ($place->modes as $mode) {
                $keys[] = WorkspacePlace::ofLocation($place, $mode)->key();
                $labels[] = $place->labelFor($mode);
            }
        }

        if (count($keys) === 1) {
            return null;
        }

        $field = LayoutFieldData::build()->name('place')->options($keys)->optionLabels($labels)->finish();

        return LayoutField::build()->key('place')->label('Place')->style(FieldStyle::Choice)->field($field)->finish();
    }

    private function form(Agent $agent, ProjectData $project, Component|null $place = null): Component
    {
        $assigning = $place !== null;
        $action = $assigning ? 'assign' : 'unassign';

        $question = $assigning
            ? "Assign {$agent->name} to {$project->label}?"
            : "Unassign {$agent->name} from {$project->label}?";

        $form = LayoutFormData::build()
            ->method(ActionMethod::Post)
            ->href(route('agents.project.access', ['agent' => $agent->id], false))
            ->fixed([
                'seenRevision' => $agent->project_revision,
                'project' => $project->id,
                ...($assigning ? [] : ['access' => ProjectAccessSetting::Off->value]),
            ])
            ->isKeyed(true)
            ->holdSeen(true)
            ->confirmation($question.' '.($assigning ? self::ADDITION : self::CONSEQUENCES))
            ->finish();

        $fields = $place === null ? [] : [
            $place,
            $this->access(),
        ];

        $submit = LayoutAction::build()
            ->key('submit')
            ->label(ucfirst($action))
            ->action(LayoutActionData::build()->submits(true)->finish())
            ->finish();

        return LayoutForm::build()
            ->key("{$action}-{$agent->id}")
            ->form($form)
            ->style(FormStyle::Inline)
            ->children(...[...$fields, $submit])
            ->finish();
    }

    // How the agent holds the project it is assigned: read only first, so writes are a choice made on purpose.
    private function access(): Component
    {
        $field = LayoutFieldData::build()
            ->name('access')
            ->value(ProjectAccessSetting::ReadOnly->value)
            ->options([ProjectAccessSetting::ReadOnly->value, ProjectAccessSetting::Writable->value])
            ->optionLabels(['Read only', 'Writes'])
            ->finish();

        return LayoutField::build()->key('access')->label('Access')->style(FieldStyle::Choice)->field($field)->finish();
    }
}
