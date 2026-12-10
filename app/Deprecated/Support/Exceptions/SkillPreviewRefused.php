<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Exceptions;

use RuntimeException;

/**
 * A skill command run from the command line with no journal owner to act as.
 *
 * @deprecated
 */
final class SkillPreviewRefused extends RuntimeException {}
