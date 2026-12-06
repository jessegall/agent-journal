<?php

declare(strict_types=1);

final class FrontendSourceReadFailed extends RuntimeException
{
    public static function at(string $path): self
    {
        return new self("The frontend source lister failed while reading {$path}.");
    }
}
