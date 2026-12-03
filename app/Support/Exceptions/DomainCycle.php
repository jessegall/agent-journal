<?php

declare(strict_types=1);

namespace App\Support\Exceptions;

use App\Support\Bootstrap\Exceptions\DomainDeclarationError;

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
