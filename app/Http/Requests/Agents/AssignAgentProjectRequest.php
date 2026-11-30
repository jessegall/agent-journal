<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Commands\AssignAgentProject\AssignAgentProjectCommand;
use App\Models\Agents\Agent;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Values\CurrentPlacement;
use App\Projects\Values\ProjectWorkspace;
use App\Projects\Values\WorkspacePlace;

final class AssignAgentProjectRequest extends AgentProjectRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        if ($this->boolean('withdraw')) {
            $rules['seenChange'][] = 'ulid';
        }

        return [
            ...$rules,
            'withdraw' => [
                'sometimes',
                'accepted',
                'prohibits:place,allowsDirectWrites',
            ],
            'place' => [
                'missing_with:withdraw',
                'required_without:withdraw',
                'string',
                WorkspacePlace::validationRule(),
            ],
            'allowsDirectWrites' => $this->string('place')->endsWith(':'.WorkspaceMode::Direct->value)
                ? [
                    'required',
                    'accepted',
                ]
                : [
                    'missing_with:withdraw',
                    'sometimes',
                    'boolean',
                ],
        ];
    }

    public function command(Agent $agent, ProjectDirectory $projects): AssignAgentProjectCommand
    {
        $workspace = $this->boolean('withdraw') ? new CurrentPlacement() : $this->workspace($projects);

        return new AssignAgentProjectCommand(
            $agent->id,
            $workspace,
            $this->integer('seenRevision'),
            $this->seenChangeId(),
        );
    }

    private function workspace(ProjectDirectory $projects): ProjectWorkspace
    {
        $place = WorkspacePlace::fromKey($this->string('place')->toString());

        return $projects->ownerWorkspaceFor($place->sourceId, $place->sourceType, $place->mode);
    }
}
