<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Commands\ChangeAgentEffort\ChangeAgentEffortCommand;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A change of the effort the agent's session runs on, chosen in its menu above the composer, sent once under its
 * request id; the agent comes from the route, and the driver refuses a effort it does not offer.
 */
final class ChangeAgentEffortRequest extends FormRequest
{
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

    public function command(string $agentId): ChangeAgentEffortCommand
    {
        return new ChangeAgentEffortCommand(
            $agentId,
            $this->string('sessionId')->lower()->toString(),
            $this->string('requestId')->lower()->toString(),
            $this->string('effort')->toString(),
        );
    }
}
