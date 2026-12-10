<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AddAttribute;

use Attribute;

/**
 * A class that carries another attribute, beside an interface that carries none and an anonymous class.
 */
#[\Deprecated]
#[Attribute]
final class Shelf
{
    public function stocked(): object
    {
        return new class {};
    }
}

/**
 * An interface the tool puts the attribute on.
 */
#[\Deprecated]
interface Stocked {}

/**
 * A trait that carries the attribute already.
 */
#[\Deprecated]
trait Counted {}
