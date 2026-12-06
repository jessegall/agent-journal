<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Entity;

/**
 * Belongs to the Reminders domain: its commands and events. Only classes inside Domain\Reminders implement it.
 */
interface ReminderEntity extends Entity {}
