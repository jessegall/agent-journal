<?php

declare(strict_types=1);

namespace App\Engine\Data\Attributes;

use Attribute;
use Spatie\LaravelData\Attributes\Validation\NotRegex;

/**
 * Refuses a text with anything but plain ASCII signs, line ends and tabs.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class PlainAscii extends NotRegex
{
    public function __construct()
    {
        parent::__construct('/[^\t\n\r\x20-\x7E]/');
    }
}
