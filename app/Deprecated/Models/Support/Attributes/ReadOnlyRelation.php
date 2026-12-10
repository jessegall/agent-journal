<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Attributes;

use Attribute;

/** The relation reaches another record's child and generates only read methods. 
 * @deprecated
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class ReadOnlyRelation {}
