<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The reads and writes of the Rules domain for other domains: none, as no other domain uses any.
 */
final readonly class RulesApi implements DomainApi {}
