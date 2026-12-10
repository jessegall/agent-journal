<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Attributes\Commands;

use Attribute;

/**
 * The command runs only under a request key. Its receipt answers a repeat for retentionDays; after that the key is
 * kept as an expired receipt, refused when used again, until refusalDays.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class RequiresRequestKey
{
    public function __construct(public int $retentionDays, public int $refusalDays) {}
}
