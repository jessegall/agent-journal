<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\AddDocTag;

/**
 * A documented class with an anonymous class inside.
 *
 * @deprecated
 */
final class Shelf
{
    public function stocked(): object
    {
        return new class {};
    }
}

/**
 * @deprecated
 */
interface Stocked {}

/**
 * A trait that carries the tag already.
 *
 * @deprecated
 */
trait Counted {}
