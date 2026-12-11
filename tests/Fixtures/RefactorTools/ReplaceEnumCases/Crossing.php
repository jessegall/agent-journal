<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ReplaceEnumCases;

use Tests\Fixtures\RefactorTools\ReplaceEnumCases\Support\Light;
use Tests\Fixtures\RefactorTools\ReplaceEnumCases\Support\Sign;

/**
 * A class naming an old case, a kept case and a case of the same name on another enum.
 */
final class Crossing
{
    /**
     * @return list<object>
     */
    public function shown(): array
    {
        return [Light::Amber, Light::Red, Sign::Amber];
    }
}
