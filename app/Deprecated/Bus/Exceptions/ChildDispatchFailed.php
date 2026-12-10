<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Exceptions;

use RuntimeException;
use Throwable;

/**
 * A yielded child command failed; the failure is thrown back into the producer at its yield, where it may catch it.
 *
 * @deprecated
 */
final class ChildDispatchFailed extends RuntimeException
{
    public function __construct(public readonly Throwable $cause)
    {
        parent::__construct($cause->getMessage(), previous: $cause);
    }
}
