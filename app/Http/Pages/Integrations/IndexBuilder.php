<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Http\Pages\Integrations\Index as IntegrationsPageData;
use App\Web\Creation\SurfaceContext;

use App\Actors\Contracts\CurrentActor;
use App\Connections\Integrations\IntegrationCatalogue;
use App\Web\Creation\Contracts\ContextPageBuilder;

/**
 * Builds the Integrations page for its viewer: the viewer's catalogue, drawn on the declared layout with the chosen
 * service in the reader.
 */
final readonly class IndexBuilder implements ContextPageBuilder
{
    public function __construct(
        private IntegrationCatalogue $catalogue,
        private IntegrationsIndex $layout,
        private CurrentActor $actors,
    ) {}

    public function build(SurfaceContext $context): IntegrationsPageData
    {
        $visit = $context->visit();

        $catalogue = $this->catalogue->forOwner($this->actors->actor(), $visit->string('cursor')->toString());

        return IntegrationsPageData::build()
            ->shown($this->layout->of($catalogue, $visit->string('service')->toString()))
            ->finish();
    }
}
