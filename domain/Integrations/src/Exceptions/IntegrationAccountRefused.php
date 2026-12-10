<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use RuntimeException;

/**
 * Thrown when a change to an integration account is refused; it has a refusal code.
 */
final class IntegrationAccountRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for an actor that already holds an account with the service.
     */
    public static function alreadyExists(string $provider): self
    {
        $message = "The actor already holds a {$provider} account: delete it first.";

        return new self('integration.already_exists', $message);
    }

    /**
     * The refusal for a code that is wrong, spent or past its time.
     */
    public static function codeRefused(): self
    {
        return new self('integration.code_refused', 'The code is wrong, already used or past its time.');
    }

    /**
     * The refusal for an account that is not connected yet.
     */
    public static function notConnected(int $number): self
    {
        return new self('integration.not_connected', "Integration account {$number} is not connected.");
    }

    /**
     * The refusal for a token the service does not accept.
     */
    public static function tokenRefused(string $provider): self
    {
        return new self('integration.token_refused', "{$provider} does not accept the token.");
    }
}
