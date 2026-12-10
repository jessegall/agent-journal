<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Attributes;

use Attribute;

/** The model scope is generated onto the model's resolver as a narrowing of the same name. 
 * @deprecated
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class ResolverNarrowing {}
