<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A listener or job that only draws something, such as a mark in a chat: when it fails, the work it describes goes on.
 */
interface DisplayOnly {}
