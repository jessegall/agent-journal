<?php

declare(strict_types=1);

namespace App\Engine\Http\Exceptions;

use RuntimeException;

/**
 * Stops a download whose answer grew past its limit.
 */
final class ResponseTooLarge extends RuntimeException {}
