<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Engine\Options\Option;
use Domain\Projects\Exceptions\ProjectRefused;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The link script's report: the one-time code as the bearer value, the computer and folder it ran in and that folder's git remote.
 */
final class LinkFolderRequest extends FormRequest
{
    /**
     * The folder is always sent, the remote only when the folder has one.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'machine' => [
                'required',
                'string',
                'max:255',
            ],
            'folder' => [
                'required',
                'string',
                'max:1000',
            ],
            'remote' => [
                'sometimes',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * The one-time code the script sends as its bearer value; refused when it sent none.
     */
    public function code(): string
    {
        return Option::fromValue($this->bearerToken())->getOrThrow(ProjectRefused::linkCodeRefused());
    }

    /**
     * What the script reported about its folder.
     *
     * @return array<string, string>
     */
    public function reported(): array
    {
        return $this->safe()->only(['machine', 'folder', 'remote']);
    }
}
