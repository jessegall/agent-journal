<?php

declare(strict_types=1);

namespace Domain\Plans;

use App\Entity;

/**
 * Belongs to the Plans domain: its commands and events. Only classes inside Domain\Plans implement it.
 */
interface PlanEntity extends Entity {}
