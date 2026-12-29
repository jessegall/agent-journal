<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Facade;

/**
 * The services made once for a piece of work, in a program that does one piece after another.
 */
#[Scoped]
final readonly class SharedServices
{
    public function __construct(private Application $app) {}

    /**
     * Forgets them, so the next piece of work gets new ones, also the ones behind facades.
     */
    public function forget(): void
    {
        $this->app->forgetScopedInstances();

        Facade::clearResolvedInstances();
    }
}
