<?php

declare(strict_types=1);

namespace Domain\Integrations\Providers;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Support\ListReadRegistry;
use App\Deprecated\Projects\Contracts\RepositoryAccountSource;
use Domain\Integrations\Contracts\GithubCredentialClient as GithubCredentialClientContract;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\CredentialService\GithubCredentialClient;
use Domain\Integrations\Support\GithubRepositoryAccountSource;
use Illuminate\Support\ServiceProvider;

/**
 * @deprecated
 */
final class IntegrationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RepositoryAccountSource::class, GithubRepositoryAccountSource::class);
        $this->app->bind(GithubCredentialClientContract::class, GithubCredentialClient::class);
    }

    public function boot(ListReadRegistry $lists): void
    {
        $lists->register(PageData::Integrations, IntegrationAccount::class);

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
