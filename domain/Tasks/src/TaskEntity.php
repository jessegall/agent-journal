<?php

declare(strict_types=1);

namespace Domain\Tasks;

use App\Entity;

/**
 * Belongs to the Tasks domain: its commands and events. Only classes inside Domain\Tasks implement it.
 */
interface TaskEntity extends Entity {}
