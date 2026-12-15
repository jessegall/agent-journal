<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Requests\Concerns\HasNextAddress;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The folder of the user's machine the folder picker chose for the new project, and where the form goes on to.
 */
final class ConnectFolderRequest extends FormRequest
{
    use HasNextAddress;

    /**
     * The folder is an absolute path.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...self::nextAddressRules(),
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
