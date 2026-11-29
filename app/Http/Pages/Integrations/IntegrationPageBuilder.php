<?php

declare(strict_types=1);

namespace App\Http\Pages\Integrations;

use App\Connections\Data\IntegrationServiceData;
use App\Connections\Integrations\IntegrationRegistry;
use App\Web\Creation\Contracts\PageBuilder;
use Illuminate\Http\Request;

/**
 * Builds the Integrations page from the registry of loaded modules.
 */
final readonly class IntegrationPageBuilder implements PageBuilder
{
    public function __construct(private IntegrationRegistry $registry) {}

    public function build(Request $visit): IntegrationPageData
    {
        return IntegrationPageData::from(['services' => array_map(IntegrationServiceData::fromModule(...), $this->registry->all())]);
    }
}
