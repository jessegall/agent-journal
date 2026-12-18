<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\ManifestProblem;

/**
 * The services a folder of service files offers, by key in order, and why each file left out was left out.
 */
final class ManifestReading extends JournalDto
{
    /**
     * @param  array<string, IntegrationManifestData>  $services
     * @param  list<ManifestDiagnostic>  $diagnostics
     */
    public function __construct(
        public readonly array $services,
        public readonly array $diagnostics,
    ) {}

    /**
     * The reading of what each file gave: the service it declares, or why it was left out.
     *
     * @param  list<IntegrationManifestData|ManifestDiagnostic>  $read
     * @return self
     */
    public static function of(array $read): self
    {
        $services = [];
        $diagnostics = [];

        foreach ($read as $found) {
            if ($found instanceof ManifestDiagnostic) {
                $diagnostics[] = $found;
            } else {
                $services[$found->key] = $found;
            }
        }

        ksort($services);

        return new self($services, $diagnostics);
    }

    /**
     * A reading that offers no service, for a problem with the folder itself.
     */
    public static function refused(ManifestProblem $problem): self
    {
        return new self([], [ManifestDiagnostic::of('manifests', 'folder', $problem)]);
    }
}
