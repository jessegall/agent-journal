<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

/**
 * The build of a provider's image ended without the image, so every start that waits for it waits for nothing.
 */
final readonly class DriverImageBuildFailed implements DriverImageEvent
{
    /**
     * @param  string  $providerKey
     * @param  string  $output  what Docker said last
     */
    public function __construct(public string $providerKey, public string $output) {}
}
