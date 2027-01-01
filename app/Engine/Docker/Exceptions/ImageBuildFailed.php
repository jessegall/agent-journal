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

    /**
     * Fails for a build whose answer stopped before Docker reported that it built the image, or that left no image behind.
     */
    public static function unfinished(string $image): self
    {
        return new self("Docker's build of the image {$image} ended without the image it should have built.");
    }

    /**
     * Fails for a build whose image changes the files the journal relies on.
     */
    public static function unsealed(): self
    {
        return new self('The image changes files that the journal relies on, so it isn’t used.');
    }

    /**
     * Fails for a progress message of a build that cannot be read.
     */
    public static function unreadableTrace(): self
    {
        return new self("Docker's build sent a progress message the journal cannot read.");
    }

    /**
     * Fails for a build that printed a line longer than the journal reads.
     */
    public static function truncated(string $image): self
    {
        return new self("Docker's build of the image {$image} printed a line too long to read.");
    }
}
