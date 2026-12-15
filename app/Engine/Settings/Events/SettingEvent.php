<?php

declare(strict_types=1);

namespace App\Engine\Settings\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to a setting's value.
 */
interface SettingEvent extends BusMessage {}
