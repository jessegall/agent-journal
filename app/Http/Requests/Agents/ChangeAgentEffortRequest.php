<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Commands\ChangeAgentRunSettings\ChangeAgentRunSettingsCommand;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A change of the effort the agent's session runs on, chosen in its menu above the composer, sent once under its
 * request id; the agent comes from the route, and the driver refuses a effort it does not offer.
 */
#[Scoped]
final class ChangeAgentEffortRequest extends FormRequest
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
            'effort' => [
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
            null,
            $this->string('effort')->toString(),
        );
    }
}
