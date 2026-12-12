<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Chat\Data\CreateChatData;
use Illuminate\Foundation\Http\FormRequest;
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
}
