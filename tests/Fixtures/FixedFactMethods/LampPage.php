<?php

declare(strict_types=1);

namespace Tests\Fixtures\FixedFactMethods;

/**
 * The page of a lamp, whose children each name their own key.
 */
abstract class LampPage
{
    /**
     * The key of the page.
     */
    abstract public static function key(): string;

    /**
     * The name every lamp page shares.
     */
    public static function name(): string
    {
        return 'lamp';
    }
}
