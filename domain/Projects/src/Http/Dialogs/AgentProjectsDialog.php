<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Dialogs;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Attributes\DialogComponent;
use App\Http\Data\CreationOptionData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Dialogs\Contracts\PageDialog;
use App\Http\Requests\DialogRequest;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\ProjectChoiceData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Models\Agent;
use Domain\Projects\Commands\EndProjectCheckout\EndProjectCheckoutCommand;
use Domain\Projects\Data\AgentProjectsData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Http\StoredProjectChoiceSource;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * Reads the projects an agent holds, the one it works in first, and then every other project with the way to add it.
 */
#[Policy(Agent::class, Authorize::Update)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[DialogComponent('components/project/AgentProjectsDialog')]
final readonly class AgentProjectsDialog implements PageDialog
{
    public function __construct(
        private DialogRequest $request,
        private AgentsApi $agents,
        private StoredProjectChoiceSource $choices,
        private ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function content(): AgentProjectsData
    {
        $agent = $this->agents->findOrFailById($this->request->recordId());

        return $this->projectsOf($agent);
    }

    /**
     * The projects the agent holds and those it can still get.
     */
    private function projectsOf(AgentContract $agent): AgentProjectsData
    {
        $checkouts = ProjectCheckout::query()->activeOf($agent->actorId)->with('project')->get()->values()->all();

        return AgentProjectsData::from([
            'title' => __('projects.agent_projects.title', ['agent' => $agent->name]),
            'projects' => [...self::heldLinesOf($checkouts), ...$this->addableLinesOf($agent, $checkouts)],
        ]);
    }

    /**
     * A line for each project the agent holds, the one it works in first.
     *
     * @param  list<ProjectCheckout>  $checkouts
     * @return list<ReaderLineData>
     */
    private static function heldLinesOf(array $checkouts): array
    {
        $lines = [];

        foreach ($checkouts as $checkout) {
            $lines[] = self::heldLineOf($checkout, $lines === []);
        }

        return $lines;
    }

    /**
     * A line for each project the agent does not hold yet.
     *
     * @param  AgentContract  $agent
     * @param  list<ProjectCheckout>  $checkouts
     * @return list<ReaderLineData>
     */
    private function addableLinesOf(AgentContract $agent, array $checkouts): array
    {
        $actor = $this->actors->actorOf($agent->actorId);
        $heldIds = array_column($checkouts, 'project_id');
        $lines = [];

        foreach ($this->choices->choicesFor($actor) as $choice) {
            $isAddable = $choice->folders !== [] && ! in_array($choice->option->value, $heldIds, true);

            if ($isAddable) {
                $lines[] = self::addableLineOf($agent, $choice);
            }
        }

        return $lines;
    }

    /**
     * The line of a project the agent holds, with the way to remove it.
     */
    private static function heldLineOf(ProjectCheckout $checkout, bool $isCurrent): ReaderLineData
    {
        $lineKey = $isCurrent ? 'projects.agent_projects.works_here' : 'projects.agent_projects.beside';
        $line = __($lineKey, ['folder' => $checkout->mode->label()]);

        $remove = PageActionData::ofCommand(
            __('core.frontend.words.remove'),
            EndProjectCheckoutCommand::class,
            $checkout->project_id,
            ['checkout' => $checkout->id],
        );

        return ReaderLineData::withLineAndAction($checkout->project->name, $line, $remove);
    }

    /**
     * The line of a project the agent does not hold: added in its own folder, or as a separate copy while another agent
     * works in that folder; without an action when neither can be had.
     */
    private static function addableLineOf(AgentContract $agent, ProjectChoiceData $choice): ReaderLineData
    {
        $project = $choice->option;
        $name = $project->label;
        $line = $project->note->getOrElse($name);

        foreach ($choice->folders as $folder) {
            if (! $folder->isUnavailable) {
                return ReaderLineData::withLineAndAction($name, $line, self::addActionOf($agent, $choice, $folder));
            }
        }

        return ReaderLineData::withLineUnder($name, $line);
    }

    /**
     * The action that gives the agent the project in that folder.
     */
    private static function addActionOf(
        AgentContract $agent,
        ProjectChoiceData $choice,
        CreationOptionData $folder,
    ): PageActionData {
        $isCopy = $folder->value === FolderMode::SeparateCopy->value;
        $labelKey = $isCopy ? 'projects.agent_projects.add_copy' : 'projects.agent_projects.add';

        $href = route('projects.agents.store', [
            'agent' => $agent->id,
            'project' => $choice->option->value,
            'folder' => $folder->value,
        ]);

        return PageActionData::post(__($labelKey), $href);
    }
}
