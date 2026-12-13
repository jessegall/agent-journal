<?php

declare(strict_types=1);

namespace App\Engine\Domains\Attributes;

use Attribute;

/**
 * A value of a record's Data that a child of the record keeps, so it fills no column of the record itself.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class ChildValue {}
