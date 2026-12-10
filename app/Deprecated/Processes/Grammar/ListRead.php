<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Grammar;

use App\Deprecated\Processes\Grammar\Unparsed\GrammarContext;

/**
 * A list read into its parent node, with the context it was read in.
 *
 * @deprecated
 */
final readonly class ListRead
{
    public function __construct(public GrammarContext $context, public int $parent) {}
}
