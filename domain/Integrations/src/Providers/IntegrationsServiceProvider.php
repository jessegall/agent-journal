<?php

declare(strict_types=1);

namespace Domain\Integrations\Providers;

use App\Access\Contracts\SystemEntryPolicies;
use App\Projects\Contracts\RepositoryAccounts;
use App\Projects\Policies\ConnectionsPolicy;
use Domain\Integrations\Contracts\GithubCredentialClient as GithubCredentialClientContract;
use Domain\Integrations\Support\CredentialService\GithubCredentialClient;
use Domain\Integrations\Support\GithubRepositoryAccounts;
use Illuminate\Support\ServiceProvider;

final class IntegrationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RepositoryAccounts::class, GithubRepositoryAccounts::class);
        $this->app->bind(GithubCredentialClientContract::class, GithubCredentialClient::class);
    }

    public function boot(SystemEntryPolicies $systemEntries): void
    {
        // The clone worker connects the folder it cloned into as a project.
        $systemEntries->allow('repository clone', ConnectionsPolicy::class);

        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/integrations.php');

        if ($this->servesCredentials()) {
            $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/credential-service.php');
        }

        $this->loadViewsFrom(dirname(__DIR__, 2).'/resources/views', 'integrations');
    }

    /**
     * Whether this process is the credential service, the one that answers the credential operations.
     */
    private function servesCredentials(): bool
    {
        return (bool) $this->app->make('config')->get('journal.integrations.credential_service.serves');
    }
}
