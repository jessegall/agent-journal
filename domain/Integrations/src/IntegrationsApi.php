<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The reads and writes of the Integrations domain for other domains: none, as no other domain uses any.
 */
final readonly class IntegrationsApi implements DomainApi {}
