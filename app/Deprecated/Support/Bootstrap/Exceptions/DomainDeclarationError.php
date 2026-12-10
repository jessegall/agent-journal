<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Bootstrap\Exceptions;

use RuntimeException;

/**
 * A domain declaration the application refuses to start with.
 *
 * @deprecated
 */
abstract class DomainDeclarationError extends RuntimeException {}
