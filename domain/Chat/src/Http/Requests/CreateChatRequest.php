<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Domain\Chat\Dtos\NewChatChoices;
use Illuminate\Foundation\Http\FormRequest;
use PhpOption\Option;

/**
 * A new chat: its name, the project it works in, and the account, model and effort its agent runs on.
 */
final class CreateChatRequest extends FormRequest
{
    /**
     * The rules the new chat's choices follow.
     *
     * @return array<string, list<string>>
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
            'project' => [
                'nullable',
                'string',
            ],
        ];
    }

    /**
     * The new chat's choices.
     */
    public function chat(): NewChatChoices
    {
        $projectText = $this->string('project')->toString();
        $project = Option::fromValue($projectText, '');

        return new NewChatChoices(
            $this->string('label')->toString(),
            $this->string('account')->toString(),
            $this->string('model')->toString(),
            $this->string('effort')->toString(),
            $project,
        );
    }
}
