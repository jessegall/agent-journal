<?php

declare(strict_types=1);

namespace App\Engine\Search\Attributes;

use Attribute;

/**
 * Says that a record of the model whose name holds the words stands before all else a search finds, such as a tag.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class FoundFirst
{
    /**
     * The most records that stand first, so the others are found too.
     */
    public const int LIMIT = 3;
}
