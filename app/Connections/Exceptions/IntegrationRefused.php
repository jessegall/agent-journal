<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use RuntimeException;

/**
 * An integration module the journal refuses before it builds anything from it, naming the module and the JSON path
 * of what it refuses; the path is the whole manifest when the module cannot be read at all.
 */
final class IntegrationRefused extends RuntimeException
{
    public const string WHOLE_MANIFEST = '/';

    private function __construct(public readonly string $module, public readonly string $path, string $message)
    {
        parent::__construct($message);
    }

    public static function unreadable(string $module, string $reason): self
    {
        return new self($module, self::WHOLE_MANIFEST, "The integration module {$module} cannot be read: {$reason}.");
    }

    public static function duplicateMember(string $module, string $path): self
    {
        return new self($module, $path, "The integration module {$module} names {$path} twice.");
    }

    public static function field(string $module, string $path, string $reason): self
    {
        return new self($module, $path, "The integration module {$module} is refused at {$path}: {$reason}.");
    }

    public static function duplicateKey(string $key): self
    {
        return new self($key, '/key', "Two integration modules claim the key {$key}; neither is loaded.");
    }

    public static function missing(string $key): self
    {
        return new self($key, self::WHOLE_MANIFEST, "No integration module has the key {$key}.");
    }
}
