<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use App\Connections\Integrations\Commands\StartIntegration\StartIntegrationCommand;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's Connect of a provider, sent once under its request id, with the hosted or self-hosted web address the
 * owner chose; the command checks the address again before anything else.
 */
final class StartIntegrationRequest extends FormRequest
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
            'baseAddress' => [
                'required',
                'string',
                'url:https',
                'max:2048',
            ],
        ];
    }

    public function command(string $provider): StartIntegrationCommand
    {
        return new StartIntegrationCommand(
            $provider,
            $this->string('baseAddress')->trim()->toString(),
            $this->string('requestId')->lower()->toString(),
        );
    }
}
