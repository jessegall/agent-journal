<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A message the outbox keeps when sending it fails after the commit, and sends again until it arrives.
 */
interface RecoverableMessage {}
