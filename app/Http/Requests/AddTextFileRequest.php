<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\UploadedFile;
use Override;

/**
 * Brings a picture or file for a written text.
 */
#[Scoped]
final class AddTextFileRequest extends TextFileRequest
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rules(): array
    {
        return ['file' => ['required', 'file', 'max:20480']];
    }

    /**
     * The file that was sent.
     */
    public function uploadedFile(): UploadedFile
    {
        return $this->validated('file');
    }
}
