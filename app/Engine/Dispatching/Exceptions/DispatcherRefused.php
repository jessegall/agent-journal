<?php

declare(strict_types=1);

namespace App\Engine\Dispatching\Exceptions;

use App\Engine\Dispatching\JournalWorker;
use RuntimeException;

/**
 * A dispatcher that may not be registered.
 */
final class DispatcherRefused extends RuntimeException
{
    public static function afterStart(string $class): self
    {
        return new self("{$class} came after the engine started.");
    }

    public static function badKey(string $class, string $key): self
    {
        return new self("{$class} has the key '{$key}', which is not short, lower case, with dots and dashes.");
    }

    public static function keyTaken(string $class, string $key): self
    {
        return new self("{$class} has the key '{$key}', which another dispatcher has.");
    }

    public static function notBare(string $class): self
    {
        $base = JournalWorker::class;

        return new self("{$class} has to be a final readonly class that extends {$base} and adds nothing.");
    }
}
