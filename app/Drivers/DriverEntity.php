<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Entity;

/**
 * Belongs to the Drivers domain: its commands and events. Only classes inside App\Drivers implement it.
 */
interface DriverEntity extends Entity {}
