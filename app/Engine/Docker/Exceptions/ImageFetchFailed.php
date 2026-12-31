<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use RuntimeException;
use Throwable;

final class ImageFetchFailed extends RuntimeException
{
    /**
     * Fails for an image Docker could not get from where its name points.
     *
     * @param  string  $image
     * @param  string  $error
     * @param  Option<Throwable>  $cause
     * @return self
     */
    public static function of(string $image, string $error, Option $cause = new None()): self
    {
        $message = __('core.engine.docker.fetch_failed', [
            'image' => $image,
            'error' => $error,
        ]);

        return new self($message, previous: $cause->getOrElse(null));
    }

    /**
     * Fails for a fetch that ended without an error and without the image.
     */
    public static function unfinished(string $image): self
    {
        return new self("Docker ended the fetch of the image {$image} without holding it.");
    }
}
