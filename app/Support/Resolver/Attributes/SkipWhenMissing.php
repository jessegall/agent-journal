<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use Attribute;

/**
 * The class is not run when this resolver finds no record: a missing record is no fault here. Without this attribute
 * a resolver that must find a record refuses when there is none.
 */
#[Attribute(Attribute::TARGET_PARAMETER | Attribute::TARGET_PROPERTY)]
final readonly class SkipWhenMissing {}
