<?php

declare(strict_types=1);

namespace Domain\Skills\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a skill is refused.
 */
final class SkillRefused extends DomainRefusal {}
