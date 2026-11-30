<?php

declare(strict_types=1);

namespace App\Http\View\Integrations;

use App\Actors\Contracts\CurrentActor;
use App\Connections\Data\IntegrationCatalogueData;
use App\Connections\Integrations\IntegrationCatalogue;
use App\Http\Requests\Connections\IntegrationsRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Integrations page: the services the journal can connect to, the owner's accounts at them and the connections
 * still under way.
 */
#[TypeScript]
final class IntegrationsPage extends Data
{
    /** The key of the service read, or '' for the first. */
    public readonly string $service;

    /** Where the tunnel is set up, leading back here; Connect needs it before a service can send the owner back. */
    public readonly string $tunnelSettingsUrl;

    public readonly Lazy|IntegrationCatalogueData $catalogue;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(IntegrationCatalogue::class)]
        public readonly IntegrationCatalogue $integrations,
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
        #[Hidden, FromContainer(IntegrationsRequest::class)]
        public readonly IntegrationsRequest $request,
    ) {
        $this->service = $this->request->service();
        $this->tunnelSettingsUrl = route('settings.settings', ['section' => 'tunnel', 'back' => 'integrations'], false);
        $this->catalogue = Lazy::closure(fn () => $this->resolveCatalogue());
    }

    // ----------[ Resolvers ]----------

    private function resolveCatalogue(): IntegrationCatalogueData
    {
        return $this->integrations->forOwner($this->actors->actor(), $this->request->cursor());
    }
}
