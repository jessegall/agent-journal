<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Data\ManifestDiagnosticData;
use Domain\Integrations\Enums\ManifestProblem;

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

    /**
     * A reading that offers no service, for a problem with the folder itself.
     */
    public static function refused(ManifestProblem $problem): self
    {
        return new self([], [ManifestDiagnosticData::of('manifests', 'folder', $problem)]);
    }
}
