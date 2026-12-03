<?php

declare(strict_types=1);

namespace Domain\Integrations\Providers;

use App\Projects\Contracts\RepositoryAccounts;
use Domain\Integrations\Support\GithubRepositoryAccounts;
use Illuminate\Support\ServiceProvider;

final class IntegrationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RepositoryAccounts::class, GithubRepositoryAccounts::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/integrations.php');
        $this->loadViewsFrom(dirname(__DIR__, 2).'/resources/views', 'integrations');
    }
}
