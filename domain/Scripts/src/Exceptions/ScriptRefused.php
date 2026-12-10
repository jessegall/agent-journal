<?php

declare(strict_types=1);

namespace Domain\Scripts\Exceptions;

use Domain\Scripts\Language\ScriptSyntaxError;
use RuntimeException;

/**
 * A script refused, with the refusal code a caller answers by.
 */
final class ScriptRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a name that is empty or too long.
     */
    public static function invalidName(string $name): self
    {
        return new self('script.invalid_name', "A script's name holds 1 to 120 characters, not \"{$name}\".");
    }

    /**
     * The refusal for a source that does not read as a script.
     */
    public static function syntax(ScriptSyntaxError $error): self
    {
        return new self('script.syntax', $error->getMessage());
    }
}
