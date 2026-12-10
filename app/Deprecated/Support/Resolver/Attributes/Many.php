<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Attributes;

use Attribute;
use App\Deprecated\Support\Resolver\Attributes\Resolve;

/**
 * Says a resolver parameter resolves as every matching record, a collection: the short form of
 * #[Resolve(Resolve::COLLECTION)].
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class Many extends Resolve
{
    public function __construct()
    {
        parent::__construct(self::COLLECTION);
    }
}
