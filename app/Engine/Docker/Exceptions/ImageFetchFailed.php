<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use RuntimeException;

final class ImageFetchFailed extends RuntimeException
{
    /**
     * Fails for an image Docker could not get from where its name points.
     */
    public static function of(string $image, string $error): self
    {
        return new self("Docker could not fetch the image {$image}: {$error}");
    }

    /**
     * Fails for a fetch that ended without an error and without the image.
     */
    public static function unfinished(string $image): self
    {
        return new self("Docker ended the fetch of the image {$image} without holding it.");
    }
}
