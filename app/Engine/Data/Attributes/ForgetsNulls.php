<?php

declare(strict_types=1);

namespace App\Engine\Data\Attributes;

use Attribute;

/**
 * Marks a group of fields in which one that is sent as null is forgotten. In any other group a page sends, null says that
 * the field was left empty, and it is left out.
 */
#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER)]
final readonly class ForgetsNulls {}
