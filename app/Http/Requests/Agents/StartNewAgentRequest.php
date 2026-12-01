<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Commands\StartNewAgent\StartNewAgentCommand;
use App\Agents\Enums\AgentPlace;
use App\Agents\Enums\ProjectAccess;
use App\Agents\Values\NewConversationStart;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectLocationRefused;
use App\Projects\Values\NoProject;
use App\Projects\Values\ProjectWorkspace;
use App\Values\ChosenAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\ProhibitedIf;

/**
 * The form for starting a new agent: the driver, the model (a name or default) and, optionally, the signed-in account
 * with the sign-in revision shown. The start dialog also supplies its effort, title and workspace choice.
 */
final class StartNewAgentRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Enum|ProhibitedIf>>
     */
    public function rules(): array
    {
        return [
            'driver' => [
                'required',
                'string',
                'max:32',
            ],
            'model' => [
                'required',
                'string',
                'max:100',
            ],
            'accountId' => [
                'nullable',
                'ulid',
                'required_with:accountRevision',
            ],
            'accountRevision' => [
                'nullable',
                'integer',
                'min:0',
                'required_with:accountId',
            ],
            'effort' => [
                'nullable',
                'string',
                'max:32',
                'required_with:title',
            ],
            'title' => [
                'nullable',
                'string',
                'max:'.NewConversationStart::TITLE_MAXIMUM,
            ],
            'sourceType' => [
                'nullable',
                Rule::enum(ProjectSourceType::class),
                'required_with:sourceId,workspaceMode',
            ],
            'sourceId' => [
                'nullable',
                'ulid',
                'required_with:sourceType',
            ],
            'workspaceMode' => [
                'nullable',
                Rule::enum(WorkspaceMode::class),
                'required_with:sourceType',
            ],
            'access' => [
                'nullable',
                Rule::enum(ProjectAccess::class),
                'required_with:sourceType',
            ],
            // An agent on the machine works in no project: the machine itself is its place.
            'place' => [
                'nullable',
                Rule::enum(AgentPlace::class),
                Rule::prohibitedIf(fn () => $this->string('place')->toString() === AgentPlace::Machine->value
                    && $this->filled('sourceType')),
            ],
            'actor' => ['prohibited'],
        ];
    }

    /**
     * @throws ProjectLocationRefused when the named place is not one the user may start in now
     */
    public function command(ProjectDirectory $projects): StartNewAgentCommand
    {
        return new StartNewAgentCommand(
            $this->workspace($projects),
            $this->string('driver')->toString(),
            $this->string('model')->toString(),
            $this->filled('accountId')
                ? new ChosenAccount($this->string('accountId')->lower()->toString(), $this->integer('accountRevision'))
                : null,
            $this->filled('effort') ? $this->conversationStart() : null,
            $this->filled('access') ? $this->enum('access', ProjectAccess::class) : ProjectAccess::Writable,
            $this->enum('place', AgentPlace::class, AgentPlace::Container),
        );
    }

    /**
     * The workspace the user chose, or the explicit choice to start without a project.
     *
     * @throws ProjectLocationRefused
     */
    private function workspace(ProjectDirectory $projects): ProjectWorkspace|NoProject
    {
        if (! $this->filled('sourceType')) {
            return new NoProject();
        }

        $source = ProjectSourceType::from($this->string('sourceType')->toString());
        $mode = WorkspaceMode::from($this->string('workspaceMode')->toString());
        $sourceId = $this->string('sourceId')->lower()->toString();

        return $projects->workspaceFor($sourceId, $source, $mode);
    }

    /**
     * The dialog that starts a new agent's start: the effort, and the title when the user wrote one.
     */
    private function conversationStart(): NewConversationStart
    {
        return new NewConversationStart(
            $this->string('effort')->lower()->toString(),
            $this->filled('title') ? $this->string('title')->trim()->toString() : null,
        );
    }
}
