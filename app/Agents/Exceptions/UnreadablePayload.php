<?php

declare(strict_types=1);

namespace App\Agents\Exceptions;

use App\Drivers\Hooks\Concerns\RendersHookFailure;
use Symfony\Component\HttpFoundation\Response;
use UnexpectedValueException;

/**
 * A hook payload without a field its event needs, or with a value no adapter can read; the call is refused, never
 * guessed.
 *
 * @deprecated
 */
final class UnreadablePayload extends UnexpectedValueException
{
    use RendersHookFailure;

    public static function missing(string $field): self
    {
        return new self("The hook payload has no {$field}.");
    }

    public static function forValue(string $field, string $hookField): self
    {
        return new self("The hook payload's {$field} value {$hookField} cannot be read.");
    }

    protected function hookStatus(): int
    {
        return Response::HTTP_UNPROCESSABLE_ENTITY;
    }
}
