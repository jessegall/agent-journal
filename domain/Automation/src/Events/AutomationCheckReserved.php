<?php

declare(strict_types=1);

namespace Domain\Automation\Events;

/**
 * A check of an automation was reserved for the job that runs it.
 */
final readonly class AutomationCheckReserved extends AutomationUpdated {}
