<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Entity;

/**
 * Belongs to the Sessions domain: its commands and events. Only classes inside App\Sessions implement it.
 */
interface SessionEntity extends Entity {}
