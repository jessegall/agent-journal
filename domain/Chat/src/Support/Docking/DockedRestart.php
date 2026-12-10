<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Docking;

use App\Agents\Enums\RestartSetting;
use App\Agents\Enums\RestartStage;
use App\Agents\Models\AgentProject;
use App\Agents\Models\AgentRestart;
use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Processes\Enums\Tone;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use Domain\Chat\Contracts\Docking\CardContext;
use Domain\Chat\Contracts\Docking\Dockable;
use Domain\Chat\Dtos\DockDefinition;
use Domain\Chat\Enums\CardWidth;
use Domain\Chat\Enums\StateMark;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\StateLabel;
use Domain\Chat\Support\Cards\Subtitle;

/**
 * A restart of an agent as its chat shows it, one mark line such as Changed effort and model: a spinner while the
 * agent is stopped and started again, a check once it works on the new settings and an alert with the reason when it
 * failed.
 *
 * @deprecated
 */
final readonly class DockedRestart implements Dockable
{
    public function __construct(private AgentRestart $restart) {}

    public function identifyFor(DockDefinition $definition): DockIdentity
    {
        return $definition->identity($this->restart->id);
    }

    public function composeDockCard(CardContext $context): DockCard
    {
        $title = $this->changeTitle();
        $value = $this->newValues();
        $state = $this->stateLabel();
        $header = new DockHeader($title, $this->icon(), $state, [], CardWidth::Fitted, $value);
        $pieces = [new Subtitle('status', $state->text)];

        if ($this->restart->failure !== null) {
            $pieces[] = new Subtitle('failure', $this->restart->failure);
        }

        return DockCard::ofElements($header, ...$pieces);
    }

    /**
     * The model and effort the agent was changed to, in the order of the line, read from the session the change
     * applied to; a change of projects alone has none.
     */
    private function newValues(): string
    {
        if ($this->isChangingOnlyProjects()) {
            return $this->projectValues();
        }

        $resource = $this->restart->asResource();
        $sessionRecord = AgentSessionResolver::one($resource->sessionId)->resolve();
        $session = $sessionRecord->asResource();
        $values = [];

        foreach ($this->restart->settings->sortBy(fn (RestartSetting $setting) => $setting->label()) as $setting) {
            $values[] = match ($setting) {
                RestartSetting::Model => $session->model,
                RestartSetting::Effort => $session->effort,
                RestartSetting::Projects => null,
            };
        }

        return implode(', ', array_filter($values));
    }

    private function projectValues(): string
    {
        if ($this->restart->stage === RestartStage::Failed) {
            if ($this->restart->projects_restored === true) {
                return 'Kept its projects as they were';
            }

            return 'The agent could not restart';
        }

        $projects = AgentResolver::one($this->restart->agent_id)->resolve()->projectRecords->values();
        $projectIds = $projects->map(fn (AgentProject $project) => $project->project_id)->all();
        $labels = ProjectResolver::collection($projectIds)->resolve()->pluck('label', 'id')->all();

        $projectLines = $projects->map(fn (AgentProject $project) => "{$labels[$project->project_id]} {$project->mode->value}")->all();

        return implode(', ', $projectLines);
    }

    /**
     * A change of model shows a chip, a change of effort alone a lightning bolt, a change of projects alone the
     * restart's icon.
     */
    private function icon(): Icon
    {
        if ($this->restart->settings->contains(RestartSetting::Model)) {
            return Icon::Model;
        }

        if ($this->restart->settings->contains(RestartSetting::Effort)) {
            return Icon::Effort;
        }

        if ($this->isChangingOnlyProjects()) {
            return Icon::Project;
        }

        return Icon::Restart;
    }

    private function stateLabel(): StateLabel
    {
        [$text, $tone, $mark] = match ($this->restart->stage) {
            RestartStage::Waiting => [
                'Waiting for the agent to stop',
                Tone::Neutral,
                StateMark::Busy,
            ],
            RestartStage::Stopping => [
                'Stopping the agent',
                Tone::Neutral,
                StateMark::Busy,
            ],
            RestartStage::Restarted => [
                'Working on the new settings',
                Tone::Neutral,
                StateMark::Done,
            ],
            RestartStage::Failed => [
                'Not restarted',
                Tone::Danger,
                StateMark::Failed,
            ],
        };

        return new StateLabel('state', $text, $tone, $mark);
    }

    private function changeTitle(): string
    {
        if ($this->isChangingOnlyProjects()) {
            return match ($this->restart->stage) {
                RestartStage::Waiting, RestartStage::Stopping => 'Updating project access',
                RestartStage::Restarted => 'Project access updated',
                RestartStage::Failed => 'Project access not updated',
            };
        }

        $labels = $this->restart->settings->map(fn (RestartSetting $setting) => $setting->label())->sort();
        $changed = $labels->join(', ', ' and ');

        return "Changed {$changed}";
    }

    private function isChangingOnlyProjects(): bool
    {
        return $this->restart->settings->all() === [RestartSetting::Projects];
    }
}
