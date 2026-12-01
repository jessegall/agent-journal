<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use App\Connections\Contracts\IntegrationFailure;
use RuntimeException;
use Throwable;

/**
 * An integration module the journal refuses before it builds anything from it, naming the module and the JSON path
 * of what it refuses; the path is the whole manifest when the module cannot be read at all.
 */
final class IntegrationRefused extends RuntimeException implements IntegrationFailure
{
    public const string WHOLE_MANIFEST = '/';

    private function __construct(
        public readonly string $module,
        public readonly string $path,
        string $message,
        Throwable|null $cause = null,
    ) {
        parent::__construct($message, previous: $cause);
    }

    public static function unreadable(string $module, string $reason, Throwable|null $cause = null): self
    {
        return new self($module, self::WHOLE_MANIFEST, "The integration module {$module} cannot be read: {$reason}.", $cause);
    }

    public static function duplicateMember(string $module, string $path): self
    {
        return new self($module, $path, "The integration module {$module} names {$path} twice.");
    }

    public static function field(string $module, string $path, string $reason, Throwable|null $cause = null): self
    {
        return new self($module, $path, "The integration module {$module} is refused at {$path}: {$reason}.", $cause);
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
