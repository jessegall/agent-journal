<?php

declare(strict_types=1);

namespace App\Bus\Effects\Exceptions;

use RuntimeException;

final class RolledBack extends RuntimeException {}
