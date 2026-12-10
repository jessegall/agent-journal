<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Exceptions;

use App\Deprecated\Notifications\Contracts\Refusals\FieldRefusal;
use RuntimeException;

/**
 * @deprecated
 */
final class AgentProjectsStale extends RuntimeException implements FieldRefusal
{
    public static function readAgain(): self
    {
        return new self('The projects changed meanwhile. Review the current choices before saving.');
    }

    public function field(): string
    {
        return 'readAtRevision';
    }

    public function fieldError(): string
    {
        return $this->getMessage();
    }
}
