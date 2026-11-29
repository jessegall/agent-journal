<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Actors\Contracts\CurrentActor;
use App\Connections\Integrations\IntegrationCatalogue;
use App\Web\Creation\Contracts\PageBuilder;
use Illuminate\Http\Request;

/**
 * Builds the Integrations page for its viewer: the viewer's catalogue, drawn on the declared layout with the chosen
 * service in the reader.
 */
final readonly class IntegrationPageBuilder implements PageBuilder
{
    public function __construct(
        private IntegrationCatalogue $catalogue,
        private IntegrationsIndex $layout,
        private CurrentActor $actors,
    ) {}

    public function build(Request $visit): IntegrationsPageData
    {
        $catalogue = $this->catalogue->forOwner($this->actors->actor(), $visit->string('cursor')->toString());

        return IntegrationsPageData::build()
            ->shown($this->layout->of($catalogue, $visit->string('service')->toString()))
            ->finish();
    }
}
