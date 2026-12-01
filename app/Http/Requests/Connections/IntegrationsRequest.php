<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The Integrations page's query: where the list of the owner's accounts goes on from, and the service read.
 */
final class IntegrationsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'cursor' => [
                'nullable',
                'string',
                'max:500',
            ],
            'service' => [
                'nullable',
                'string',
                'max:100',
            ],
        ];
    }

    public function service(): string
    {
        return $this->string('service')->toString();
    }

    public function cursor(): string
    {
        return $this->string('cursor')->toString();
    }
}
