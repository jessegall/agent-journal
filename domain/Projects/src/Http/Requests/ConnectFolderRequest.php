<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The folder of the user's machine the folder picker chose for the setup's project.
 */
final class ConnectFolderRequest extends FormRequest
{
    /**
     * The folder is an absolute path.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'folder' => [
                'required',
                'string',
                'starts_with:/',
                'max:1000',
            ],
        ];
    }

    /**
     * The folder chosen.
     */
    public function folderLocation(): string
    {
        return rtrim((string) $this->validated('folder'), '/');
    }
}
