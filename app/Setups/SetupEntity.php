<?php

declare(strict_types=1);

namespace App\Setups;

use App\Entity;

/**
 * Belongs to the Setups domain: its commands and events. Only classes inside App\Setups implement it.
 */
interface SetupEntity extends Entity {}
