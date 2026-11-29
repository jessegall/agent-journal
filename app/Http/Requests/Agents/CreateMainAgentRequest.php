<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Commands\CreateMainAgent\CreateMainAgentCommand;
use App\Agents\Values\NewConversationStart;
use App\Models\Projects\Project;
use App\Values\ChosenAccount;
use Illuminate\Foundation\Http\FormRequest;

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
     * @return array<string, list<string>>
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
            'actor' => ['prohibited'],
        ];
    }

    public function command(): CreateMainAgentCommand
    {
        return new CreateMainAgentCommand(
            Project::findLocal()->id,
            $this->string('driver')->toString(),
            $this->string('model')->toString(),
            $this->filled('accountId')
                ? new ChosenAccount($this->string('accountId')->lower()->toString(), $this->integer('accountRevision'))
                : null,
            $this->filled('effort') ? $this->conversationStart() : null,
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
