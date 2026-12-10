<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Connections;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The name of the folder the browser's chooser gave, a hint shown to the owner only; absent without a chooser.
 *
 * @deprecated
 */
#[Scoped]
final class IssueProjectExportAttemptRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'folderName' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function folderName(): string|null
    {
        if ($this->filled('folderName')) {
            return $this->string('folderName')->value();
        }

        return null;
    }
}
