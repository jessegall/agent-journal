<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\Attributes\SensitiveTool;
use App\Mcp\JournalTool;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\IntegrationOffer;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatOwnerAccounts;
use Domain\Integrations\Support\InstallationAddress;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Mcp\Request;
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
        private readonly ChatOwnerAccounts $ownerAccounts,
        private readonly ActorResolver $actors,
    ) {}

    /**
     * Each service the journal offers with how far the agent's own account is, where a user opens it, and its reads.
     */
    public function handle(Request $request, CurrentActor $current): Response
    {
        if ($request->all() !== []) {
            return Response::error(__('integrations.mcp.tools.index.no_arguments'));
        }

        $actorId = $current->actor()->actorId();
        $accounts = IntegrationAccount::query()->forActor($actorId)->get()->keyBy('provider');
        $offers = [];

        foreach ($this->services->all() as $service) {
            $offers[] = $this->offerOf($service, $accounts);
        }

        foreach ($this->ownerAccounts->usableBy($current->actor()) as $account) {
            $offers[] = $this->ownerOfferOf($account);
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
     * The service as the agent sees it, with its own account of the service when it has one.
     *
     * @param  IntegrationManifestData  $service
     * @param  Collection<array-key, IntegrationAccount>  $accounts
     * @return IntegrationOffer
     */
    private function offerOf(IntegrationManifestData $service, Collection $accounts): IntegrationOffer
    {
        $account = $accounts->get($service->key);

        $values = [
            'provider' => $service->key,
            'name' => $service->name,
            'state' => IntegrationAccount::MISSING,
            'account' => Optional::create(),
            'accountHref' => Optional::create(),
            'reads' => $service->operations(),
        ];

        if ($account instanceof IntegrationAccount) {
            $values['state'] = $account->readiness()->value;
            $values['account'] = $account->id;
            $values['accountHref'] = $this->address->route('integrations.show', ['integration' => $account->id]);
        }

        return IntegrationOffer::from($values);
    }

    /**
     * An account of the person a chat is for, which the agent may use: its actions are in integration_actions_index.
     */
    private function ownerOfferOf(IntegrationAccount $account): IntegrationOffer
    {
        $owner = $this->actors->actorOf($account->owner_actor_id)->name();

        return IntegrationOffer::from([
            'provider' => $account->provider,
            'name' => __('integrations.mcp.tools.index.for_owner', [
                'service' => $account->service_name,
                'owner' => $owner,
            ]),
            'state' => $account->readiness()->value,
            'account' => $account->id,
            'accountHref' => Optional::create(),
            'reads' => [],
        ]);
    }
}
