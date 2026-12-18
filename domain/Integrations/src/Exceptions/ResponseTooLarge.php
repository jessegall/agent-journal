<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use RuntimeException;

/**
 * Stops a download whose answer grew past its limit.
 */
final class ResponseTooLarge extends RuntimeException {}
