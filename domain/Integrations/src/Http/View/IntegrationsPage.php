<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\View;

use App\Actors\Contracts\CurrentActor;
use Domain\Integrations\Data\GithubConnectionData;
use Domain\Integrations\Models\IntegrationAccount;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Integrations page: the owner's connected GitHub account, when there is one, or the way to connect it.
 */
#[TypeScript]
final class IntegrationsPage extends Data
{
    #[Computed]
    public GithubConnectionData|Optional $github {
        get => $this->githubConnection();
    }

    public function __construct(
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
    ) {}

    private function githubConnection(): GithubConnectionData|Optional
    {
        $account = IntegrationAccount::githubOf($this->actors->actor());

        if ($account === null) {
            return Optional::create();
        }

        return GithubConnectionData::fromIntegrationAccount($account);
    }
}
