<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use App\Connections\Integrations\Commands\ReconnectIntegration\ReconnectIntegrationCommand;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's reconnect of one account, sent once under its request id.
 */
final class ReconnectIntegrationRequest extends FormRequest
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
        ];
    }

    public function command(string $account): ReconnectIntegrationCommand
    {
        return new ReconnectIntegrationCommand($account, $this->string('requestId')->lower()->toString());
    }
}
