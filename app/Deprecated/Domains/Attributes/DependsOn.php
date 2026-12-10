<?php

declare(strict_types=1);

namespace App\Deprecated\Domains\Attributes;

use App\Deprecated\Domains\Domain;
use Attribute;

/**
 * Marks a command handler or listener that uses a domain its own domain optionally requires: the bus skips it while
 * that domain is off or not installed. It is the only way code may depend on whether a domain runs.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class DependsOn
{
    /**
     * @param  class-string<Domain>  $domain
     */
    public function __construct(public string $domain) {}
}
