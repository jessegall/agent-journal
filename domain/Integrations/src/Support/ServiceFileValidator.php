<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\Contracts\ReleaseValidator;
use Domain\Integrations\Dto\ManifestDiagnostic;
use Domain\Integrations\IntegrationRegistry;
use Override;

/**
 * Checks the service files a release ships: a file the journal would leave out is a fault of the release.
 */
final readonly class ServiceFileValidator implements ReleaseValidator
{
    public function __construct(private IntegrationRegistry $services) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function problems(): array
    {
        return array_map(self::problemOf(...), $this->services->diagnostics());
    }

    /**
     * The fault one service file has.
     */
    private static function problemOf(ManifestDiagnostic $diagnostic): string
    {
        return __('integrations.release_check.problem', ['problem' => $diagnostic->line()]);
    }
}
