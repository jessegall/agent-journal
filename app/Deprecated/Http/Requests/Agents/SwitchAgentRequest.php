<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Agents;

use App\Agents\Commands\SwitchAgent\SwitchAgentCommand;
use App\Deprecated\Drivers\DriverKey;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's switch of an agent: the driver, the signed-in account of it, and the model.
 *
 * @deprecated
 */
#[Scoped]
final class SwitchAgentRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'driver' => [
                'required',
                'string',
                'max:64',
            ],
            'accountId' => [
                'required',
                'ulid',
            ],
            'model' => [
                'required',
                'string',
                'max:128',
            ],
        ];
    }

    public function command(string $agentId): SwitchAgentCommand
    {
        return new SwitchAgentCommand(
            $agentId,
            driver: DriverKey::fromString($this->string('driver')->toString()),
            accountId: $this->string('accountId')->lower()->toString(),
            model: $this->string('model')->toString(),
        );
    }
}
