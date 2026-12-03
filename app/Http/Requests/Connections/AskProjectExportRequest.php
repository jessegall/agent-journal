<?php

declare(strict_types=1);

namespace App\Http\Requests\Connections;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The folder of the machine the owner asks for, and the name it is exported under.
 */
final class AskProjectExportRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'exportId' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9][a-z0-9-]*$/',
            ],
            'hostPath' => [
                'required',
                'string',
                'max:1000',
                'regex:/^\/[^\n]*$/',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'exportId.regex' => 'Use lowercase letters, digits and dashes, starting with a letter or a digit.',
            'hostPath.regex' => 'Give the full path of the folder, starting with /.',
        ];
    }

    public function exportId(): string
    {
        return $this->string('exportId')->value();
    }

    public function hostPath(): string
    {
        return $this->string('hostPath')->value();
    }
}
