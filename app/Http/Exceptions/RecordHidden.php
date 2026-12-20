<?php

declare(strict_types=1);

namespace App\Http\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Says that the viewer gets no record, with the same words whether it is gone or belongs to somebody else.
 */
final class RecordHidden extends NotFoundHttpException
{
    /**
     * The answer for a record that is gone or that its policy refused.
     */
    public static function because(Throwable $failure): self
    {
        return new self(previous: $failure);
    }
}
