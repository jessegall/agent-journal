<?php

declare(strict_types=1);

namespace App\Http;

use App\Entity;

/**
 * Belongs to the Http domain: its commands and events. Only classes inside App\Http implement it.
 */
interface HttpEntity extends Entity {}
