<?php

declare(strict_types=1);

namespace App\Engine\Projects\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Illuminate\Support\Number;

/**
 * A file of an actor's folder that is not read, with the refusal code a caller answers by.
 */
final class CheckoutFileRefused extends DomainRefusal
{
    /**
     * Refuses a file larger than a caller may read.
     */
    public static function tooLarge(string $path, int $bytesLimit): self
    {
        $limit = Number::fileSize($bytesLimit);

        return new self('checkout_file.too_large', __('core.engine.projects.checkout_file_refused.too_large', [
            'path' => $path,
            'limit' => $limit,
        ]));
    }

    /**
     * Refuses a path that leads out of the folder, also through a link.
     */
    public static function outside(string $path): self
    {
        return new self('checkout_file.outside', __('core.engine.projects.checkout_file_refused.outside', [
            'path' => $path,
        ]));
    }

    /**
     * Refuses an import of a file no import may read: CLAUDE.local.md, the .journal folder or a file Git ignores.
     */
    public static function private(string $path): self
    {
        return new self('checkout_file.private', __('core.engine.projects.checkout_file_refused.private', [
            'path' => $path,
        ]));
    }

    /**
     * Refuses to overwrite a file that changed since the caller read it.
     */
    public static function changed(string $path): self
    {
        return new self('checkout_file.changed', __('core.engine.projects.checkout_file_refused.changed', [
            'path' => $path,
        ]));
    }

    /**
     * Refuses to write in an actor that has no folder on the server.
     */
    public static function noFolder(): self
    {
        return new self('checkout_file.no_folder', __('core.engine.projects.checkout_file_refused.no_folder'));
    }

    /**
     * Refuses a list of more files than a caller may read.
     */
    public static function tooMany(string $fileName, int $filesLimit): self
    {
        return new self('checkout_file.too_many', __('core.engine.projects.checkout_file_refused.too_many', [
            'name' => $fileName,
            'limit' => $filesLimit,
        ]));
    }
}
