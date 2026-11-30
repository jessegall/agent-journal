<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use App\Connections\Integrations\Commands\DisconnectIntegration\DisconnectIntegrationCommand;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's disconnect of one account, at the generation their page showed.
 */
final class DisconnectIntegrationRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'generation' => [
                'required',
                'integer',
                'min:1',
            ],
        ];
    }

    public function command(string $account): DisconnectIntegrationCommand
    {
        return new DisconnectIntegrationCommand($account, $this->integer('generation'));
    }
}
