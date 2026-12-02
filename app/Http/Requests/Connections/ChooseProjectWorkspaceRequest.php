<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The owner's choice of the project an agent works in, under the request id a retry of the same choice keeps.
 */
final class ChooseProjectWorkspaceRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'requestId' => [
                'required',
                'string',
                'ulid',
            ],
        ];
    }

    public function requestId(): string
    {
        return $this->string('requestId')->value();
    }
}
