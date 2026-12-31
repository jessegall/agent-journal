<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Attributes\SensitiveTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Mcp\JournalTool;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\IntegrationOffer;
use Domain\Integrations\Enums\IntegrationAccountStatus;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatOwnerAccountReader;
use Domain\Integrations\Support\InstallationAddress;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;
use Spatie\LaravelData\Optional;

#[SensitiveTool]
#[Name('integrations_index')]
#[Description('integrations.mcp.tools.index.description')]
final class IndexIntegrationsTool extends JournalTool
{
    public function __construct(
        private readonly IntegrationRegistry $services,
        private readonly InstallationAddress $address,
        private readonly ChatOwnerAccountReader $ownerAccounts,
        private readonly ActorResolver $actors,
    ) {}

    /**
     * Each service the journal offers with how far the account the agent may use is, where a user opens it, and its reads.
     */
    public function handle(CurrentActor $current): Response
    {
        $actor = $current->actor();

        $github = $this->services->github();
        $closed = $this->ownerAccounts->closedNowTo($actor, $github->key);

        $accounts = $this->ownerAccounts->readableNowBy($actor)
            ->concat($this->accountsOf($closed))
            ->concat($this->waitingFor($actor))
            ->unique('id')
            ->groupBy('provider');

        $reasons = $closed->map(static fn (IntegrationAccountRefused $reason): string => $reason->getMessage());

        $offers = $this->offersOf($github, $accounts->get($github->key, new Collection()), $reasons);

        foreach ($this->ownerAccounts->usableNowBy($actor) as $service) {
            $offers[] = $this->ownerOfferOf($service->account);
        }

        return Response::json(['services' => $offers]);
    }

    /**
     * The tool takes no arguments.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [];
    }

    /**
     * The accounts that the reasons are about.
     *
     * @param  Collection<string, IntegrationAccountRefused>  $reasons  by the id of the account
     * @return Collection<int, IntegrationAccount>
     */
    private function accountsOf(Collection $reasons): Collection
    {
        return IntegrationAccount::query()->loadingDescribedService()
            ->whereKey($reasons->keys()->all())
            ->get()
            ->toBase();
    }

    /**
     * The accounts the agent asked for that wait for a user to sign in.
     *
     * @param  Actor  $actor
     * @return Collection<int, IntegrationAccount>
     */
    private function waitingFor(Actor $actor): Collection
    {
        return IntegrationAccount::query()
            ->loadingDescribedService()
            ->forActor($actor->actorId())
            ->withStatus(IntegrationAccountStatus::Waiting)
            ->newestNumberFirst()
            ->get()
            ->toBase();
    }

    /**
     * The service as the agent sees it: once for each account of its own, or once without any.
     *
     * @param  IntegrationManifestData  $service
     * @param  Collection<array-key, IntegrationAccount>  $accounts
     * @param  Collection<string, string>  $reasons  why an account cannot be read, by its id
     * @return list<IntegrationOffer>
     */
    private function offersOf(IntegrationManifestData $service, Collection $accounts, Collection $reasons): array
    {
        if ($accounts->isEmpty()) {
            return [$this->offerOf($service)];
        }

        return $accounts->map(fn (IntegrationAccount $account): IntegrationOffer => $this->offerOf(
            $service,
            new Some($account),
            Option::fromValue($reasons->get($account->id)),
        ))->values()->all();
    }

    /**
     * The service with the agent's account of it, when it has one.
     *
     * @param  IntegrationManifestData  $service
     * @param  Option<IntegrationAccount>  $connected
     * @param  Option<string>  $reason  why the account cannot be read, which its name then says
     * @return IntegrationOffer
     */
    private function offerOf(
        IntegrationManifestData $service,
        Option $connected = new None(),
        Option $reason = new None(),
    ): IntegrationOffer {
        $values = [
            'provider' => $service->key,
            'name' => $service->name,
            'state' => IntegrationReadiness::Missing,
            'account' => Optional::create(),
            'accountHref' => Optional::create(),
            'reads' => $service->operations(),
        ];

        foreach ($connected as $account) {
            $values['name'] = $account->title();
            $values['state'] = $account->readiness();
            $values['account'] = $account->id;
            $values['accountHref'] = $this->address->route('integrations.show', ['integration' => $account->id]);
        }

        foreach ($reason as $why) {
            $values['name'] = "{$values['name']} · {$why}";
        }

        return IntegrationOffer::from($values);
    }

    /**
     * An account of the person a chat is for, which the agent may use: its actions are in integration_actions_index.
     */
    private function ownerOfferOf(IntegrationAccount $account): IntegrationOffer
    {
        $owner = $this->actors->actorOf($account->owner_actor_id)->name();

        return new IntegrationOffer(
            provider: $account->provider,
            name: __('integrations.mcp.tools.index.for_owner', [
                'service' => $account->service_name,
                'owner' => $owner,
            ]),
            state: $account->readiness(),
            account: $account->id,
            accountHref: Optional::create(),
            reads: [],
        );
    }
}
