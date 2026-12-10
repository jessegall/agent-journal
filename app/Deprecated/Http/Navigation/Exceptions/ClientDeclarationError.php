<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Exceptions;

use RuntimeException;

/**
 * A page, navigation or section declaration the application refuses to start with.
 *
 * @deprecated
 */
abstract class ClientDeclarationError extends RuntimeException {}
