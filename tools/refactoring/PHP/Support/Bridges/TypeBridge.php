<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Bridges;

use PhpParser\Node\Expr;
use Tools\Refactoring\PHP\Support\TypeFamilyIndex;

/**
 * What a vendor's calls give back, which the tree does not hold as their code lies outside it: one class per vendor.
 */
interface TypeBridge
{
    /**
     * The full class name the value has through this vendor's call, none when the value is no such call.
     */
    public function typeOf(Expr $value, TypeFamilyIndex $types): string|null;

    /**
     * The full class name of the values a loop over the value gets through this vendor's call, none when the value is
     * no such call.
     */
    public function elementTypeOf(Expr $value, TypeFamilyIndex $types): string|null;
}
