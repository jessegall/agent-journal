<?php

declare(strict_types=1);

namespace App\Processes;

use App\Entity;

/**
 * Belongs to the Processes domain: its commands and events. Only classes inside App\Processes implement it.
 */
interface ProcessEntity extends Entity {}
