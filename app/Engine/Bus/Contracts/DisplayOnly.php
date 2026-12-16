<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * A listener, job or command that only draws something, such as a mark: when it fails, the work it describes goes on.
 */
interface DisplayOnly {}
