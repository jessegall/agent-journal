<?php

declare(strict_types=1);

namespace App\Engine\Data\Attributes;

use Attribute;
use Spatie\LaravelData\Attributes\Validation\NotRegex;

/**
 * Refuses a text with a line end in it.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class OneLine extends NotRegex
{
    public function __construct()
    {
        parent::__construct('/[\r\n\x{0085}\x{2028}\x{2029}]/u');
    }
}
