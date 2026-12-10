<?php

declare(strict_types=1);

namespace App\Engine\Secrets\Exceptions;

use RuntimeException;

/**
 * Thrown when the installer wrote no sealing key, or one of the wrong size.
 */
final class SecretKeyMissing extends RuntimeException
{
    /**
     * The refusal that names the setting to fill.
     */
    public static function forSetting(string $setting): self
    {
        return new self("The setting {$setting} holds no sealing key of the right size.");
    }
}
