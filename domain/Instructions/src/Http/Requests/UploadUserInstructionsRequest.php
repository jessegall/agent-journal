<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * The Markdown files a user uploads, each to become a piece of instructions.
 */
final class UploadUserInstructionsRequest extends FormRequest
{
    /**
     * The rules the upload keeps: one file or more.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'files' => [
                'required',
                'array',
            ],
            'files.*' => [
                'file',
            ],
        ];
    }

    /**
     * The files sent.
     *
     * @return list<UploadedFile>
     */
    public function uploads(): array
    {
        $sent = (array) $this->file('files');
        $files = array_filter($sent, static fn (mixed $file): bool => $file instanceof UploadedFile);

        return array_values($files);
    }
}
