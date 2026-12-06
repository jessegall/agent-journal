<?php

declare(strict_types=1);

namespace App\Messages;

use App\Entity;

/**
 * Belongs to the Messages domain: its commands and events. Only classes inside App\Messages implement it.
 */
interface MessageEntity extends Entity {}
