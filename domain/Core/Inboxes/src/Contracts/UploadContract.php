<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A file given in an inbox, as other domains get it: what it is, and its stored copy to read, show or download.
 */
interface UploadContract extends ApiRecord
{
    /**
     * The inbox it was given in.
     */
    public string $inboxId { get; }

    /**
     * The actor who uploaded it.
     */
    public string $actorId { get; }

    /**
     * Its name, with its extension.
     */
    public string $name { get; }

    /**
     * Its MIME type, such as image/png.
     */
    public string $mimeType { get; }

    /**
     * Its size in bytes.
     */
    public int $size { get; }

    /**
     * When it was given.
     */
    public Carbon $createdAt { get; }

    /**
     * The extension of its name in small letters; empty for a name without one.
     */
    public function extension(): string;

    /**
     * Where an agent opens it in its container.
     */
    public function containerPath(): string;

    /**
     * Whether it lies in the shared folder, where every agent finds it.
     */
    public function isShared(): bool;

    /**
     * Whether its copy is still stored.
     */
    public function isStored(): bool;

    /**
     * Whether it is text, by its MIME type.
     */
    public function isText(): bool;

    /**
     * Whether it is an image, an SVG drawing too.
     */
    public function isImage(): bool;

    /**
     * Whether it is a PDF.
     */
    public function isPdf(): bool;

    /**
     * Its text, for a text file small enough to read whole; none for any other file.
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

    /**
     * The stored file, opened to be read from its start; none when its copy is gone.
     *
     * @return Option<resource>
     */
    public function openStored(): Option;

    /**
     * The stored file for the browser to show: an image or a PDF in place under its own type, any other file as a
     * download.
     */
    public function show(): StreamedResponse;

    /**
     * The stored file as a download under its own name.
     */
    public function download(): StreamedResponse;
}
