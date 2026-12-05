<?php

declare(strict_types=1);

namespace App\Http\Navigation;

use App\Access\Contracts\VisibilityCheck;
use App\Actors\Contracts\CurrentActor;
use Illuminate\Contracts\Container\Container;

/**
 * Runs a declaration's visibility checks for the actor of this request, in order, stopping at the first refusal.
 */
final readonly class VisibilityCheckRunner
{
    public function __construct(
        private CurrentActor $actors,
        private Container $container,
    ) {}

    /**
     * @param  list<class-string<VisibilityCheck>>  $checks
     */
    public function allow(array $checks): bool
    {
        $actor = $this->actors->actor();

        return array_all($checks, fn (string $check) => $this->container->make($check)->allows($actor));
    }
}
