<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\Contracts\ReleaseValidator;
use Domain\Integrations\IntegrationRegistry;
use Override;
use Throwable;

/**
 * Checks that the journal can read the service file a release ships.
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
        try {
            $this->services->github();
        } catch (Throwable $failure) {
            return [__('integrations.release_check.problem', ['problem' => $failure->getMessage()])];
        }

        return [];
    }
}
