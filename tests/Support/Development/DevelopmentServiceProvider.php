<?php

declare(strict_types=1);

namespace Tests\Support\Development;

use Illuminate\Support\ServiceProvider;
use NunoMaduro\Collision\Adapters\Laravel\Commands\TestCommand;
use Tools\PageReloads\PageReloadTree;

/**
 * Adds the commands for working on the project itself, and puts its own test command in the place of the framework's.
 */
final class DevelopmentServiceProvider extends ServiceProvider
{
    /**
     * The test command of the project.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        TestCommand::class => SingleProcessTestCommand::class,
    ];

    /**
     * Adds the commands.
     */
    public function boot(): void
    {
        $this->commands([PageReloadTree::class]);
    }
}
