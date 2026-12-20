<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\FactAttributes;

/**
 * A wire says its colour and its length.
 */
interface Wire
{
    /**
     * Its colour.
     */
    public static function colour(): string;

    /**
     * Its length.
     */
    public function length(): int;
}
