<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Entity;

/**
 * Belongs to the Accounts domain: its commands and events. Only classes inside App\Accounts implement it.
 */
interface AccountEntity extends Entity {}
