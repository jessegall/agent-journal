<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\ManifestDiagnosticData;

/**
 * The services a folder of service files offers, by key in order, and why each file left out was left out.
 */
final class ManifestReading extends JournalDto
{
    /**
     * @param  array<string, IntegrationManifestData>  $services
     * @param  list<ManifestDiagnosticData>  $diagnostics
     */
    public function __construct(
        public readonly array $services,
        public readonly array $diagnostics,
    ) {}
}
