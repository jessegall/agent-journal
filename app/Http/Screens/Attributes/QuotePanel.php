<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use Attribute;

/**
 * Marks the panel page of an editor that opens with the words chosen in the text.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class QuotePanel {}
