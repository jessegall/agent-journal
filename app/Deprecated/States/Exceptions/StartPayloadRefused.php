<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use InvalidArgumentException;

/**
 * A state was asked to start from a payload its constructor does not take, or a payload no single state takes.
 *
 * @deprecated
 */
final class StartPayloadRefused extends InvalidArgumentException
{
    public static function of(string $stateClass, object $payload): self
    {
        $payloadClass = $payload::class;

        return new self("{$stateClass} does not start from {$payloadClass}.");
    }

    public static function noRecipient(object $payload): self
    {
        $payloadClass = $payload::class;

        return new self("No registered state starts from {$payloadClass}.");
    }

    /**
     * @param  list<string>  $stateClasses
     */
    public static function sharedBy(object $payload, array $stateClasses): self
    {
        $payloadClass = $payload::class;
        $recipients = implode(', ', $stateClasses);

        return new self("{$payloadClass} starts more than one state ({$recipients}): name the state class to make.");
    }
}
