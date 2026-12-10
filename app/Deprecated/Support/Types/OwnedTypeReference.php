<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Types;

use Spatie\TypeScriptTransformer\References\CustomReference;

/**
 * @deprecated
 */
final class OwnedTypeReference extends CustomReference
{
    /** @param class-string $source */
    public function __construct(string $group, string $symbol, public readonly string $source)
    {
        parent::__construct($group, $symbol);
    }
}
