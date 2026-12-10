<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use Attribute;

/**
 * Says a resolver parameter resolves as an option, a record or none: the short form of #[Resolve(Resolve::OPTIONAL)].
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Optional extends Resolve
{
    public function __construct()
    {
        parent::__construct(self::OPTIONAL);
    }
}
