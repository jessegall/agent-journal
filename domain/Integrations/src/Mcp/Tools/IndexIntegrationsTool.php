<?php

declare(strict_types=1);

namespace Domain\Integrations\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Http\Contracts\InstallationAddress;
use App\Mcp\Contracts\SensitiveTool;
use App\Mcp\JournalTool;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\IntegrationOfferData;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Collection;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Override;
use Spatie\LaravelData\Optional;

#[Description('integrations.mcp.tools.index.description')]
final class IndexIntegrationsTool extends JournalTool implements SensitiveTool
{
    protected string $name = 'integrations_index';

    public function __construct(
        private readonly IntegrationRegistry $services,
        private readonly InstallationAddress $address,
    ) {}

    /**
     * Each service the journal offers with how far the agent's own account is, where a person opens it, and its reads.
     */
    public function handle(Request $request, CurrentActor $current): Response
    {
        if ($request->all() !== []) {
            return Response::error(__('integrations.mcp.tools.index.no_arguments'));
        }

        $actorId = $current->actor()->getKey();
        $accounts = IntegrationAccount::query()->forActor($actorId)->get()->keyBy('provider');
        $offers = [];

        foreach ($this->services->all() as $service) {
            $offers[] = $this->offerOf($service, $accounts);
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
     * @return IntegrationOfferData
     */
    private function offerOf(IntegrationManifestData $service, Collection $accounts): IntegrationOfferData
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
            $values['account'] = $account->number;
            $values['accountHref'] = $this->address->route('integrations.show', ['integration' => $account->id]);
        }

        return IntegrationOfferData::from($values);
    }
}
