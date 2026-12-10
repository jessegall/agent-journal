<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Exceptions;

use App\Deprecated\Support\Bootstrap\Exceptions\DomainDeclarationError;

/**
 * @deprecated
 */
final class DomainCycle extends DomainDeclarationError
{
    /**
     * @param  list<string>  $names
     */
    public static function for(array $names): self
    {
        $domainList = implode(', ', $names);

        return new self(sprintf(
            'Domains require each other: %s. Let one side listen to the other events instead.',
            $domainList,
        ));
    }
}
