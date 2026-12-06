<?php

declare(strict_types=1);

namespace Domain\Integrations;

use App\Entity;

/**
 * Belongs to the Integrations domain: its commands and events. Only classes inside Domain\Integrations implement it.
 */
interface IntegrationEntity extends Entity {}
