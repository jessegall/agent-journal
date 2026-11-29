<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use RuntimeException;

/**
 * An install, update or removal of an integration module the journal refuses; the active modules stay as they were.
 */
final class ModuleInstallRefused extends RuntimeException
{
    public static function shipped(string $key): self
    {
        return new self("The journal ships a module with the key {$key}; an installed module never takes its place.");
    }

    public static function installedFrom(string $key, string $location): self
    {
        return new self("The module {$key} is installed from {$location} already; update it instead.");
    }

    public static function notInstalled(string $key): self
    {
        return new self("No installed module has the key {$key}.");
    }

    public static function notFetched(string $repository, string $ref): self
    {
        return new self("The module at {$repository} could not be fetched at {$ref}.");
    }

    public static function needsApproval(string $key): self
    {
        return new self("The module {$key} runs code of its own: approve its manifest and code digests to install it.");
    }
}
