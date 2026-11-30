<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Access\OwnerAuthorizerProvider;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Commands\SetProjectAccess\SetProjectAccessCommand;
use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Values\ProjectAccessEdit;
use App\Models\Agents\Agent;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Values\WorkspacePlace;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The owner's access of an agent to one project: off for a project, or read only or writable in a place, which names
 * its project, with the agent's project revision the owner saw when choosing.
 */
final class SetProjectAccessRequest extends FormRequest
{
    /**
     * Admits the owner of the journal to manage the agent's project access.
     */
    public function authorize(CurrentActor $actors, OwnerAuthorizerProvider $owners): bool
    {
        if (! $actors->hasActor()) {
            return false;
        }

        $actor = $actors->actor();

        return $actor->isUser() && $owners->isOwner($actor);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $isOff = $this->setting() === ProjectAccessSetting::Off;
        $writesFiles = $this->setting() === ProjectAccessSetting::Writable
            && $this->string('place')->endsWith(':'.WorkspaceMode::Direct->value);

        return [
            'seenRevision' => [
                'required',
                'integer',
                'min:0',
            ],
            'project' => [
                $isOff ? 'required' : 'sometimes',
                'string',
                'regex:/\A'.WorkspacePlace::ULID_PATTERN.'\z/',
            ],
            'access' => [
                'required',
                Rule::enum(ProjectAccessSetting::class),
            ],
            'place' => $isOff
                ? ['prohibited']
                : [
                    'required',
                    'string',
                    WorkspacePlace::validationRule(),
                ],
            'allowsDirectWrites' => $writesFiles
                ? [
                    'required',
                    'accepted',
                ]
                : [
                    'sometimes',
                    'boolean',
                ],
            'actor' => ['prohibited'],
        ];
    }

    public function command(Agent $agent, ProjectDirectory $projects): SetProjectAccessCommand
    {
        return new SetProjectAccessCommand($agent->id, $this->edit($projects), $this->integer('seenRevision'));
    }

    private function edit(ProjectDirectory $projects): ProjectAccessEdit
    {
        $projectId = $this->string('project')->lower()->toString();
        $setting = $this->setting();

        if ($setting === ProjectAccessSetting::Off) {
            return ProjectAccessEdit::remove($projectId);
        }

        $place = WorkspacePlace::fromKey($this->string('place')->toString());
        $workspace = $projects->ownerWorkspaceFor($place->sourceId, $place->sourceType, $place->mode);

        // A place names its own project; a project sent beside it must be that one.
        if ($this->filled('project') && $workspace->projectId !== $projectId) {
            throw ValidationException::withMessages(['place' => 'The place belongs to another project.']);
        }

        return ProjectAccessEdit::grant($workspace, $setting);
    }

    private function setting(): ProjectAccessSetting|null
    {
        return $this->enum('access', ProjectAccessSetting::class);
    }
}
