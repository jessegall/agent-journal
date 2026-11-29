<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use App\Connections\Integrations\Enums\AttemptPhase;
use App\Exceptions\Concerns\ThrowsLater;
use RuntimeException;

/**
 * A step of a Connect attempt, or of an account, that does not fit where it stands; nothing changes.
 */
final class IntegrationAttemptRefused extends RuntimeException
{
    /**
     * @use ThrowsLater<IntegrationAttemptRefused>
     */
    use ThrowsLater;

    public static function requestReused(string $requestId): self
    {
        return new self("The request {$requestId} already started another connection.");
    }

    public static function notIn(AttemptPhase $phase, AttemptPhase ...$expected): self
    {
        $names = implode(' or ', array_map(fn (AttemptPhase $each) => $each->value, $expected));

        return new self("The connection is {$phase->value}, not {$names}.");
    }

    public static function stateMismatch(): self
    {
        return new self('The provider returned to a connection it was not sent from.');
    }

    public static function expired(): self
    {
        return new self('The connection took too long; start it again.');
    }

    public static function codeSpent(): self
    {
        return new self('This link was used already or is too old; start Connect again from the journal.');
    }

    public static function browserMismatch(): self
    {
        return new self('This browser did not start the connection, so it cannot go on with it.');
    }

    public static function notRegistered(): self
    {
        return new self('The journal has no application at this provider yet; set it up first, then connect.');
    }

    public static function grantOwnedElsewhere(): self
    {
        return new self('That provider account is connected to another owner of this journal.');
    }

    public static function cleanupPending(): self
    {
        return new self('An earlier disconnect at this service is still being cleaned up; connect again once done.');
    }

    public static function otherSubject(): self
    {
        return new self('You signed in as another account than the one you reconnect; sign in as that account.');
    }

    public static function staleGeneration(int $expected, int $current): self
    {
        return new self("The account changed since generation {$expected}; it is at generation {$current} now.");
    }
}
