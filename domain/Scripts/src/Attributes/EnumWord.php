<?php

declare(strict_types=1);

namespace Domain\Scripts\Attributes;

use App\Engine\Domains\Contracts\Domain;
use Attribute;
use UnitEnum;

/**
 * A fixed set of values a script may compare with by name: the domain it is about, its key, such as Status, and the enum
 * whose cases are the values.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class EnumWord
{
    /**
     * @param  class-string<Domain>  $domain
     * @param  string  $key
     * @param  class-string<UnitEnum>  $enum
     */
    public function __construct(public string $domain, public string $key, public string $enum) {}
}
