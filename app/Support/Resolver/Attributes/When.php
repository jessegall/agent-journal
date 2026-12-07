<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use Attribute;

/**
 * The class runs when the record is there: without it the class does nothing and nothing is wrong.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class When extends RecordCheck {}
