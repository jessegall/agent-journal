<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\UploadedFile;
use Override;

/**
 * The zip a person gives to be read, before a design system is made of it.
 */
#[Scoped]
class DesignSystemZipRequest extends ArtifactRequest
{
    /**
     * The rules of the upload; the zip itself is judged by its reader.
     *
     * @return array<string, list<string>>
     */
    #[Override]
    public function rules(): array
    {
        return ['file' => ['required', 'file']];
    }

    /**
     * The zip.
     */
    public function zip(): UploadedFile
    {
        $file = $this->file('file');

        assert($file instanceof UploadedFile);

        return $file;
    }
}
