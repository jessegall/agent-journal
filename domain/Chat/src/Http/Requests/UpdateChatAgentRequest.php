<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Domain\Chat\Http\Requests\Concerns\ChecksChatInput;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * What the agent of a chat goes on with: its account, model and effort.
 */
#[Scoped]
final class UpdateChatAgentRequest extends ChatRequest implements ChecksChatInput
{
    /**
     * The rules of the choices the agent goes on with.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'account' => ['required', 'string'],
            'model' => ['required', 'string', 'max:64'],
            'effort' => ['required', 'string', 'max:16'],
        ];
    }

    /**
     * The account the agent goes on with.
     */
    public function accountId(): string
    {
        return $this->string('account')->toString();
    }

    /**
     * The model it goes on with.
     */
    public function modelKey(): string
    {
        return $this->string('model')->toString();
    }

    /**
     * The effort it goes on with.
     */
    public function effortKey(): string
    {
        return $this->string('effort')->toString();
    }
}
