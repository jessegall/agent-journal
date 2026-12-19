<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The reads and writes of the Scripts domain for other domains: none, as no other domain uses any.
 */
final readonly class ScriptsApi implements DomainApi {}
