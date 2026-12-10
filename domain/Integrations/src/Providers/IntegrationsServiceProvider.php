<?php

declare(strict_types=1);

namespace Domain\Integrations\Providers;

use App\Access\Contracts\GrantRegistry;
use App\Http\Enums\PageData;
use App\Http\Support\ListReadRegistry;
use App\Projects\Contracts\RepositoryAccountSource;
use App\Projects\Policies\ConnectionsPolicy;
use Domain\Integrations\Contracts\GithubCredentialClient as GithubCredentialClientContract;
use Domain\Integrations\Jobs\CloneGithubRepository;
use Domain\Integrations\Policies\IntegrationPolicy;
use Domain\Integrations\Support\CredentialService\GithubCredentialClient;
use Domain\Integrations\Support\GithubRepositoryAccountSource;
use Illuminate\Support\ServiceProvider;

final class IntegrationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RepositoryAccountSource::class, GithubRepositoryAccountSource::class);
        $this->app->bind(GithubCredentialClientContract::class, GithubCredentialClient::class);
    }

    public function boot(GrantRegistry $systemEntries, ListReadRegistry $lists): void
    {
        $lists->register(PageData::Integrations, IntegrationPolicy::model());

        // The clone worker connects the folder it cloned into as a project.
        $systemEntries->allow(CloneGithubRepository::WORK, ConnectionsPolicy::class);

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
