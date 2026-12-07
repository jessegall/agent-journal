<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use Attribute;

/**
 * The record must be there: without it the class is refused before it runs.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class Assert extends RecordCheck {}
