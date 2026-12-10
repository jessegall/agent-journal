<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use Attribute;

/**
 * Says a resolver parameter resolves as one page of the matching records: the short form of
 * #[Resolve(Resolve::PAGINATOR)].
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Paged extends Resolve
{
    public function __construct()
    {
        parent::__construct(self::PAGINATOR);
    }
}
