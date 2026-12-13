<?php

declare(strict_types=1);

namespace Domain\Instructions;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The reads and writes of the Instructions domain that other domains use.
 */
final readonly class InstructionsApi implements DomainApi {}
