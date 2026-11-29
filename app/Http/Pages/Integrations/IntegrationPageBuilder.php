<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Actors\Contracts\CurrentActor;
use App\Connections\Data\IntegrationAccountListData;
use App\Connections\Data\IntegrationAttemptData;
use App\Connections\Data\IntegrationServiceData;
use App\Connections\Integrations\IntegrationModule;
use App\Connections\Integrations\IntegrationRegistry;
use App\Models\Connections\ConnectAttempt;
use App\Models\Connections\IntegrationAccount;
use App\Models\Connections\IntegrationApplication;
use App\Web\Creation\Contracts\PageBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Request;

/**
 * Builds the Integrations page for its viewer from the registry of loaded modules and the viewer's own rows.
 */
final readonly class IntegrationPageBuilder implements PageBuilder
{
    public function __construct(
        private IntegrationRegistry $registry,
        private CurrentActor $actors,
        #[Config('journal.integrations.callback_origin')]
        private string $callbackOrigin,
    ) {}

    public function build(Request $visit): IntegrationPageData
    {
        $owner = $this->actors->actor();
        $registered = IntegrationApplication::resolveRegisteredProvidersOf($owner);
        $services = array_map(
            fn (IntegrationModule $module) => IntegrationServiceData::forOwner(
                $module,
                in_array($module->key(), $registered, true),
                $this->callbackOrigin !== '',
            ),
            $this->registry->all(),
        );
        $cursor = $visit->string('cursor')->toString();
        $accounts = IntegrationAccount::findPageOf($owner, $cursor === '' ? null : $cursor);
        $open = ConnectAttempt::findOpenOf($owner, CarbonImmutable::now());
        $attempts = array_map(IntegrationAttemptData::fromAttempt(...), $open);

        return IntegrationPageData::from([
            'services' => $services,
            'accounts' => IntegrationAccountListData::fromPage($accounts),
            'attempts' => $attempts,
        ]);
    }
}
