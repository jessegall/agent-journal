<?php

declare(strict_types=1);

namespace App\Authorization\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Says why the policy of a record refused an actor that may know the record.
 */
final class PolicyRefused extends DomainRefusal
{
    /**
     * The refusal with the reason the policy gave.
     */
    public static function because(string $reason): self
    {
        return new self('policy.refused', $reason);
    }
}
