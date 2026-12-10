<?php

declare(strict_types=1);

namespace App\Providers;

use App\Engine\Reflection\CatalogueReflectorFactory;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\Contracts\TypeReflector;
use App\Engine\Reflection\ReflectionCatalogue;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the factory and the catalogue of reflected declarations for this application.
 *
 * @deprecated
 */
final class ReflectionServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ReflectionCatalogue::class);
        $this->app->singleton(ReflectorFactory::class, CatalogueReflectorFactory::class);
        $this->app->alias(ReflectorFactory::class, TypeReflector::class);
    }
}
