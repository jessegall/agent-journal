<?php

declare(strict_types=1);

namespace App\Engine\Git\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a repository cannot be read, in words for the user.
 */
final class RepositoryRefused extends DomainRefusal
{
    /**
     * Refuses a repository that did not answer, or that the user may not read.
     */
    public static function unreachable(): self
    {
        return new self('repository.unreachable', __('core.engine.git.refused.unreachable'));
    }

    /**
     * Refuses a repository with more files or bytes than are read.
     */
    public static function tooLarge(): self
    {
        return new self('repository.too_large', __('core.engine.git.refused.too_large'));
    }

    /**
     * Refuses a file that is a link or a submodule.
     */
    public static function notAFile(string $path): self
    {
        return new self('repository.not_a_file', __('core.engine.git.refused.not_a_file', ['path' => $path]));
    }

    /**
     * Refuses a file name with characters that no path may hold.
     */
    public static function unsafePath(string $path): self
    {
        return new self('repository.unsafe_path', __('core.engine.git.refused.unsafe_path', ['path' => $path]));
    }
}
