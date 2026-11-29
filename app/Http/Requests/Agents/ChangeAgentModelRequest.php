<?php

declare(strict_types=1);

namespace App\Http\Requests\Agents;

use App\Agents\Commands\ChangeAgentModel\ChangeAgentModelCommand;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A change of the model the agent's session runs on, chosen in its menu above the composer, sent once under its
 * request id; the agent comes from the route, and the driver refuses a model it does not offer.
 */
final class ChangeAgentModelRequest extends FormRequest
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
            'model' => [
                'required',
                'string',
                'max:128',
            ],
            'actor' => ['prohibited'],
        ];
    }

    public function command(string $agentId): ChangeAgentModelCommand
    {
        return new ChangeAgentModelCommand(
            $agentId,
            $this->string('sessionId')->lower()->toString(),
            $this->string('requestId')->lower()->toString(),
            $this->string('model')->toString(),
        );
    }
}
