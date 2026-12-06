<?php

declare(strict_types=1);

namespace Domain\Reporting;

use App\Entity;

/**
 * Belongs to the Reporting domain: its commands and events. Only classes inside Domain\Reporting implement it.
 */
interface ReportingEntity extends Entity {}
