<?php

declare(strict_types=1);

namespace App\Engine\Http\Exceptions;

use RuntimeException;
use Throwable;

/**
 * What went wrong with a request, named by the failure's type and code alone: the failure itself holds the whole
 * request, its keys included.
 */
final class TransportFailure extends RuntimeException
{
    /**
     * The failure without its request.
     */
    public static function of(Throwable $failure): self
    {
        $type = class_basename($failure);

        return new self("The request failed with {$type}, code {$failure->getCode()}.");
    }
}
