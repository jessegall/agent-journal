<?php

declare(strict_types=1);

namespace App\Engine\Domains\Attributes;

use Attribute;

/**
 * A value of a record's Data that another record keeps, such as a child of it or a record of the domain that listens to
 * its event, so it fills no column of the record itself.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class ChildValue {}
