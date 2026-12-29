<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A message that is sent also when the command that raised it fails, such as the news of a refusal.
 */
interface OutlivesRefusal extends BusMessage {}
