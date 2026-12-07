<?php

declare(strict_types=1);

namespace Domain\Scripts;

use App\Entity;

/**
 * Belongs to the Scripts domain: its commands and events. Only classes inside App\Scripts implement it.
 */
interface ScriptEntity extends Entity {}
