<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A new chat: its name and the agent it is with.
 */
final class CreateChatRequest extends FormRequest
{
    /**
     * The rules the chat's name and agent follow.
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
            'agent' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * The name of the chat.
     */
    public function label(): string
    {
        return $this->string('label')->toString();
    }

    /**
     * The id of the agent the chat is with.
     */
    public function agentId(): string
    {
        return $this->string('agent')->toString();
    }
}
