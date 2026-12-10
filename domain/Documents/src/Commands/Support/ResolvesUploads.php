<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\Support;

use Domain\Documents\Exceptions\DocumentBodyMissing;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\TextUploadResolver;

/**
 * Reads an open upload for a handler: by its id, locked, refused once its time ran out, and the text a document,
 * report or edit is written from, given inline or taken from the sealed upload it names.
 *
 * @deprecated
 */
trait ResolvesUploads
{
    /**
     * The upload of this id, locked; refused once its time ran out.
     */
    private function unexpiredUpload(string $uploadId): TextUpload
    {
        /**
         * @var TextUpload $upload
         */
        $upload = TextUploadResolver::one($uploadId)->unexpired()->locked()->resolve();

        return $upload;
    }

    /**
     * The text of a document, report or edit: the body given inline, or the body of the upload it names, which the
     * handler consumes.
     *
     * @throws DocumentBodyMissing
     */
    private function bodyOf(string|null $body = null, string|null $uploadId = null): string
    {
        if ($this->hasBodyOnly($body, $uploadId)) {
            return $body;
        }

        if ($this->hasUploadOnly($body, $uploadId)) {
            return $this->unexpiredUpload($uploadId)->body;
        }

        throw DocumentBodyMissing::forInput();
    }

    /**
     * @phpstan-assert-if-true !=null $body
     * @phpstan-assert-if-true =null $uploadId
     */
    private function hasBodyOnly(string|null $body = null, string|null $uploadId = null): bool
    {
        return $body !== null && $uploadId === null;
    }

    /**
     * @phpstan-assert-if-true =null $body
     * @phpstan-assert-if-true !=null $uploadId
     */
    private function hasUploadOnly(string|null $body = null, string|null $uploadId = null): bool
    {
        return $body === null && $uploadId !== null;
    }
}
