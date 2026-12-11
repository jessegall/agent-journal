<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use Attribute;

/**
 * Marks a method that decodes JSON whose keys the journal does not name, such as a tool's own JSON line or a script's
 * literal of any JSON type, which no Data class can hold; JsonDecodeScan allows it only on the methods it lists.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class DecodesAnyJson {}
