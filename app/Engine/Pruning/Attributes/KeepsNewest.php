<?php

declare(strict_types=1);

namespace App\Engine\Pruning\Attributes;

use Attribute;

/**
 * The key of the setting that holds how many of a model's prunable records are kept.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class KeepsNewest
{
    public function __construct(public string $setting) {}
}
