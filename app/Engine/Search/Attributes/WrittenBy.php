<?php

declare(strict_types=1);

namespace App\Engine\Search\Attributes;

use Attribute;

/**
 * The column of the model that holds the actor who wrote a row, which a search narrows to one writer by.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class WrittenBy
{
    public function __construct(public string $column = 'actor_id') {}
}
