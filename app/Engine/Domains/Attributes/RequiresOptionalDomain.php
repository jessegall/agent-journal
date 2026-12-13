<?php

declare(strict_types=1);

namespace App\Engine\Domains\Attributes;

use App\Engine\Domains\Contracts\Domain;
use Attribute;

/**
 * A class that only exists while the named domain is on.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class RequiresOptionalDomain
{
    /**
     * @param  class-string<Domain>  $domain
     */
    public function __construct(public string $domain) {}
}
