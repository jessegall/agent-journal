<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Engine\Actors\CurrentActor;
use App\Engine\Projects\Enums\FolderMode;
use App\Http\ProjectChoices\ProjectChoiceReader;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Chat\Data\CreateChatData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;
use PhpOption\Option;

/**
 * A new chat: its name, the project it works in, and the account, model and effort its agent runs on.
 */
final class CreateChatRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * The rules the new chat's choices follow.
     *
     * @return array<string, list<string|In|Enum>>
     */
    public function rules(): array
    {
        return [
            'label' => [
                'required',
                'string',
                'max:120',
            ],
            'account' => [
                'required',
                'string',
            ],
            'model' => [
                'required',
                'string',
                'max:64',
            ],
            'effort' => [
                'required',
                'string',
                'max:16',
            ],
            'folder' => [
                'nullable',
                Rule::enum(FolderMode::class),
            ],
            'project' => [
                'nullable',
                'string',
                Rule::in($this->projectChoiceIds()),
            ],
            'profile' => [
                'nullable',
                'string',
            ],
        ];
    }

    /**
     * The new chat's name, and the model and effort its agent runs on.
     */
    public function chat(): CreateChatData
    {
        return CreateChatData::from([
            'label' => $this->string('label')->toString(),
            'model' => $this->string('model')->toString(),
            'effort' => $this->string('effort')->toString(),
            'folderMode' => $this->enum('folder', FolderMode::class) ?? FolderMode::ProjectFolder,
        ]);
    }

    /**
     * The account the new chat's agent runs on.
     */
    public function accountId(): string
    {
        return $this->string('account')->toString();
    }

    /**
     * The project the new chat's agent works in; none for a chat without one.
     *
     * @return Option<string>
     */
    public function projectId(): Option
    {
        return $this->optionalString('project');
    }

    /**
     * The profile the new chat's agent works by; none for an agent without one.
     *
     * @return Option<string>
     */
    public function profileId(): Option
    {
        return $this->optionalString('profile');
    }

    /**
     * The ids of the projects the actor can choose; none while no domain offers projects.
     *
     * @return list<string>
     */
    private function projectChoiceIds(): array
    {
        $choices = $this->container->make(ProjectChoiceReader::class)->choicesFor($this->container->make(CurrentActor::class)->actor());

        return array_column($choices, 'value');
    }
}
