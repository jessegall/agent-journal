<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use Illuminate\Foundation\Http\FormRequest;

/**
 * What a folder's script sends: its one-time code as a bearer and the folder's real path, one absolute path with no
 * control characters and no dot segments; it asks for JSON, so a refusal is a 422, never a redirect.
 */
final class RecordProjectExportPathRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'path' => [
                'required',
                'string',
                'max:1000',
                'regex:/^\/(?!.*(?:^|\/)\.\.?(?:\/|$))[^\x00-\x1f\x7f]*$/',
            ],
            'machine' => ['nullable', 'string', 'max:120', 'regex:/^[^\x00-\x1f\x7f]*$/'],
        ];
    }

    public function code(): string
    {
        return (string) $this->bearerToken();
    }

    public function path(): string
    {
        return $this->string('path')->value();
    }

    /**
     * The name of the computer the folder is on, when it is not the journal's own.
     */
    public function hostMachineName(): string|null
    {
        $name = $this->string('machine')->trim()->value();

        return $name === '' ? null : $name;
    }
}
