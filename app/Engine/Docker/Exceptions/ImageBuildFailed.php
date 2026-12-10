<?php

declare(strict_types=1);

namespace App\Engine\Docker\Exceptions;

use RuntimeException;

final class ImageBuildFailed extends RuntimeException
{
    /**
     * Fails for an image Docker could not build.
     */
    public static function of(string $image, string $error): self
    {
        return new self("Docker could not build the image {$image}: {$error}");
    }
}
