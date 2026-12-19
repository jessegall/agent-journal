<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The reads and writes of the Skills domain for other domains: none, as no other domain uses any.
 */
final readonly class SkillsApi implements DomainApi {}
