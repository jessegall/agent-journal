<?php

declare(strict_types=1);

namespace App\Support\Types;

use Spatie\TypeScriptTransformer\References\CustomReference;

final class OwnedTypeReference extends CustomReference
{
    /** @param class-string $source */
    public function __construct(string $group, string $symbol, public readonly string $source)
    {
        parent::__construct($group, $symbol);
    }
}
