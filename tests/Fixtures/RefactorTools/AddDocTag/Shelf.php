<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AddDocTag;

/**
 * A documented class with an anonymous class inside.
 */
final class Shelf
{
    public function stocked(): object
    {
        return new class {};
    }
}

interface Stocked {}

/**
 * A trait that carries the tag already.
 *
 * @deprecated
 */
trait Counted {}
