<?php

declare(strict_types=1);

namespace App\Engine\Bus;

/**
 * Says that the bus has sent every message a committed command produced.
 */
final readonly class MessagesSent {}
