<?php

declare(strict_types=1);

namespace Domain\Rules;

use App\Entity;

/**
 * Belongs to the Rules domain: its commands and events. Only classes inside Domain\Rules implement it.
 */
interface RuleEntity extends Entity {}
