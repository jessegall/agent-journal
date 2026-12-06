<?php

declare(strict_types=1);

namespace App\States;

use App\Entity;

/**
 * Belongs to the States domain: its commands and events. Only classes inside App\States implement it.
 */
interface StateEntity extends Entity {}
