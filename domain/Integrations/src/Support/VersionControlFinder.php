<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Integrations\Contracts\VersionControl;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;

/**
 * Finds a service that keeps repositories by its short name.
 */
final readonly class VersionControlFinder
{
    public function __construct(private Journal $journal) {}

    /**
     * The service with the short name; refused for one without repositories.
     */
    public function get(string $provider): VersionControl
    {
        $services = $this->journal->extensions()->implementing(VersionControl::class)->make();

        return array_find($services, static fn (VersionControl $service): bool => $service->key() === $provider)
            ?? throw IntegrationAccountRefused::unavailable();
    }
}
