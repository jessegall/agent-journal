<?php

declare(strict_types=1);

namespace App\Support\Docker\Exceptions;

use RuntimeException;

final class ImageBuildFailed extends RuntimeException
{
    public static function of(string $image, string $error): self
    {
        return new self("Docker could not build the image {$image}: {$error}");
    }
}
