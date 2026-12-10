<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Connections;

use App\Deprecated\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What a folder's script sends: its one-time code as a bearer and the folder's real path, one absolute path with no
 * control characters and no dot segments; it asks for JSON, so a refusal is a 422, never a redirect.
 *
 * @deprecated
 */
#[Scoped]
final class RecordProjectExportPathRequest extends FormRequest
{
    use ParsesOptionalInput;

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
            'machine' => [
                'nullable',
                'string',
                'max:120',
                'regex:/^[^\x00-\x1f\x7f]*$/',
            ],
            'folder_key' => [
                'nullable',
                'required_with:machine',
                'string',
                'regex:/^[0-9a-f]{64}$/',
            ],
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
     * The key the host machine made for the folder, which its terminal sessions sign in with; none for this machine.
     */
    public function folderKey(): string|null
    {
        return $this->optionalString('folder_key');
    }

    /**
     * The name of the machine the folder is on, when it is not the journal's own.
     */
    public function hostMachineName(): string|null
    {
        return $this->optionalString('machine');
    }
}
