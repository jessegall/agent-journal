<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Attributes;

use Attribute;

/** The relation reaches another record's child and generates only read methods. */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class ReadOnlyRelation {}
