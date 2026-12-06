<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Entity;

/**
 * Belongs to the Notifications domain: its commands and events. Only classes inside App\Notifications implement it.
 */
interface NotificationEntity extends Entity {}
