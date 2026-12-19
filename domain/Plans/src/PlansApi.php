<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The reads and writes of the Plans domain for other domains: none, as no other domain uses any.
 */
final readonly class PlansApi implements DomainApi {}
