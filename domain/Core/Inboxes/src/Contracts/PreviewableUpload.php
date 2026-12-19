<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Options\Option;

/**
 * A stored file a page can preview: its name, its type, its size, whether it is still stored and its text.
 */
interface PreviewableUpload
{
    /**
     * The file's id.
     */
    public function fileId(): string;

    /**
     * The actor who uploaded the file.
     */
    public function uploaderId(): string;

    /**
     * The file's name, with its extension.
     */
    public function fileName(): string;

    /**
     * The extension of the file's name in small letters; empty for a name without one.
     */
    public function fileExtension(): string;

    /**
     * The file's MIME type, such as image/png.
     */
    public function mimeType(): string;

    /**
     * The file's size in bytes.
     */
    public function fileSize(): int;

    /**
     * Whether the file's copy is still stored.
     */
    public function isStored(): bool;

    /**
     * Whether the file is text.
     */
    public function isText(): bool;

    /**
     * Whether the file is an image, an SVG drawing too.
     */
    public function isImage(): bool;

    /**
     * Whether the file is a PDF.
     */
    public function isPdf(): bool;

    /**
     * The file's text, for a text file small enough to read whole; none for any other file.
     *
     * @return Option<string>
     */
    public function readableText(): Option;

    /**
     * The first bytes of a text file, however large it is; none for any other file.
     *
     * @param  positive-int  $bytes
     * @return Option<string>
     */
    public function textStart(int $bytes): Option;
}
