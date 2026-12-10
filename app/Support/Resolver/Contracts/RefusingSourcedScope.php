<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

use App\Support\Resolver\ResolverContext;
use Exception;

/**
 * A scope a class declares that names the refusal for finding no record, such as ProfileMissing for the profile key
 * the command names: a read of one record throws it in place of the target's own missing-record refusal.
 *
 * @deprecated
 */
interface RefusingSourcedScope extends SourcedScope
{
    /**
     * The failure a read of one record throws when the scope keeps none in the running entry.
     */
    public function missing(ResolverContext $context): Exception;
}
