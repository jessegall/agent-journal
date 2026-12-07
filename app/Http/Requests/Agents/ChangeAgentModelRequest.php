<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Commands\ChangeAgentRunSettings\ChangeAgentRunSettingsCommand;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A change of the model the agent's session runs on, chosen in its menu above the composer, sent once under its
 * request id; the agent comes from the route, and the driver refuses a model it does not offer.
 */
#[Scoped]
final class ChangeAgentModelRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'sessionId' => [
                'required',
                'ulid',
            ],
            'model' => [
                'required',
                'string',
                'max:128',
            ],
            'actor' => ['prohibited'],
        ];
    }

    public function command(string $agentId): ChangeAgentRunSettingsCommand
    {
        return new ChangeAgentRunSettingsCommand(
            $agentId,
            $this->string('sessionId')->lower()->toString(),
            $this->string('model')->toString(),
            null,
        );
    }
}
