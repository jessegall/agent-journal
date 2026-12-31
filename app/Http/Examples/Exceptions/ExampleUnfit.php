<?php

declare(strict_types=1);

namespace App\Http\Examples\Exceptions;

use LogicException;

/**
 * Thrown while the journal boots when an example is of a page that cannot have one.
 */
final class ExampleUnfit extends LogicException
{
    /**
     * The page is about a record of its address, or a policy decides who sees it.
     */
    public static function ofPage(string $example, string $page): self
    {
        return new self("{$example} is of {$page}, but only a page without a record or a policy has an example.");
    }
}
