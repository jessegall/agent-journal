<?php

declare(strict_types=1);

namespace App\Docker\Values;

/**
 * Where one part's controller starts: the exact container pinned at admission and the part's opaque key, the only
 * value the controller is given.
 */
final readonly class PartControllerTarget
{
    public function __construct(public string $containerId, public string $partKey) {}
}
