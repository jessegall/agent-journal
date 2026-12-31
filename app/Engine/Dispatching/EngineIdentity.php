<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

/**
 * One running engine, and the installation it runs for.
 */
final readonly class EngineIdentity
{
    public function __construct(
        public string $installation,
        public string $instance,
    ) {}
}
