<?php

declare(strict_types=1);

namespace Domain\Scripts\Contracts;

use App\Engine\Domains\Contracts\Domain;

/**
 * A word of the script language that belongs to a domain, whose name stands in the full name.
 */
interface DomainWord extends ScriptName
{
    /**
     * The domain it belongs to.
     *
     * @return class-string<Domain>
     */
    public static function domain(): string;
}
