<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Commands\CreateMainAgent\CreateMainAgentCommand;
use App\Agents\Values\NewConversationStart;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectLocationRefused;
use App\Projects\Values\ProjectWorkspace;
use App\Values\ChosenAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * The form for adding a main agent: the driver, the model (a name or default) and, optionally, the signed-in account
 * with the sign-in revision the form showed; from the dialog that starts a new agent also the effort, an optional title and first
 * message, so the agent is made and started in one request. The agent is made in the local project.
 */
final class CreateMainAgentRequest extends FormRequest
{
    /**
     * The longest first message a new conversation sends.
     */
    public const int FIRST_MESSAGE_MAXIMUM = 20000;

    /**
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        return [
            'requestId' => [
                'required',
                'ulid',
            ],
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
                'required_with:title,firstMessage',
            ],
            'title' => [
                'nullable',
                'string',
                'max:'.NewConversationStart::TITLE_MAXIMUM,
            ],
            'firstMessage' => [
                'nullable',
                'string',
                'max:'.self::FIRST_MESSAGE_MAXIMUM,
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
            'actor' => ['prohibited'],
        ];
    }

    /**
     * @throws ProjectLocationRefused when the named place is not one the user may start in now
     */
    public function command(ProjectDirectory $projects): CreateMainAgentCommand
    {
        return new CreateMainAgentCommand(
            $this->workspace($projects),
            $this->string('driver')->toString(),
            $this->string('model')->toString(),
            $this->filled('accountId')
                ? new ChosenAccount($this->string('accountId')->lower()->toString(), $this->integer('accountRevision'))
                : null,
            $this->filled('effort') ? $this->conversationStart() : null,
        );
    }

    /**
     * The place the user chose, checked again now; without one the installation's own environment, worked directly.
     *
     * @throws ProjectLocationRefused
     */
    private function workspace(ProjectDirectory $projects): ProjectWorkspace
    {
        if (! $this->filled('sourceType')) {
            return Environment::findDefaultOf(Project::findLocal()->id)->installationWorkspace();
        }

        return $projects->workspaceFor(
            $this->string('sourceId')->lower()->toString(),
            $this->enum('sourceType', ProjectSourceType::class) ?? ProjectSourceType::Installation,
            $this->enum('workspaceMode', WorkspaceMode::class) ?? WorkspaceMode::Direct,
        );
    }

    /**
     * The dialog that starts a new agent's start: the effort, and the title and first message when the user wrote them.
     */
    private function conversationStart(): NewConversationStart
    {
        return new NewConversationStart(
            $this->string('effort')->lower()->toString(),
            $this->filled('title') ? $this->string('title')->trim()->toString() : null,
            $this->filled('firstMessage') ? $this->string('firstMessage')->toString() : null,
        );
    }
}
