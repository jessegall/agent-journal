<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Attributes\Listeners;

use Attribute;

/**
 * Marks a listener that must take every fact it accepts even when it fails after the commit: each fact is written for
 * it in the fact's own transaction and delivered, then retried, under this key and version.
 *
 * @deprecated
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class Durable
{
    public function __construct(public string $key, public int $version) {}
}
