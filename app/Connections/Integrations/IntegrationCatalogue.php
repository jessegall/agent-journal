<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Data\IntegrationAccountListData;
use App\Connections\Data\IntegrationAttemptData;
use App\Connections\Data\IntegrationCatalogueData;
use App\Connections\Data\IntegrationServiceData;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;

/**
 * Reads what the Integrations page shows its owner from the registry of loaded modules and the owner's own rows.
 */
final readonly class IntegrationCatalogue
{
    public function __construct(
        private IntegrationRegistry $registry,
        #[Config('journal.integrations.callback_origin')]
        private string $callbackOrigin,
    ) {}

    /**
     * @param  string  $cursor  the accounts page to read, or '' for the first
     */
    public function forOwner(ActorReference $owner, string $cursor): IntegrationCatalogueData
    {
        $registered = IntegrationApplication::resolveRegisteredProvidersOf($owner);
        $services = array_map(
            fn (IntegrationModule $module) => IntegrationServiceData::forOwner(
                $module,
                in_array($module->key(), $registered, true),
                $this->callbackOrigin !== '',
            ),
            $this->registry->all(),
        );
        $accounts = IntegrationAccount::findPageOf($owner, $cursor === '' ? null : $cursor);
        $open = ConnectAttempt::findOpenOf($owner, CarbonImmutable::now());

        return IntegrationCatalogueData::from([
            'services' => $services,
            'accounts' => IntegrationAccountListData::fromPage($accounts),
            'attempts' => array_map(IntegrationAttemptData::fromAttempt(...), $open),
        ]);
    }
}
