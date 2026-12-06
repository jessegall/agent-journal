<?php

declare(strict_types=1);

namespace App\Agents;

use App\Entity;

/**
 * Belongs to the Agents domain: its commands and events. Only classes inside App\Agents implement it.
 */
interface AgentEntity extends Entity {}
