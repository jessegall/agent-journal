<?php

declare(strict_types=1);

namespace App\Settings;

use App\Entity;

/**
 * Belongs to the Settings domain: its commands and events. Only classes inside App\Settings implement it.
 */
interface SettingEntity extends Entity {}
