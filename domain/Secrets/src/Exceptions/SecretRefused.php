<?php

declare(strict_types=1);

namespace Domain\Secrets\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a secret cannot be saved.
 */
final class SecretRefused extends DomainRefusal
{
    /**
     * A name the user gave another secret.
     */
    public static function nameTaken(): self
    {
        return new self('secret.name_taken', __('secrets.refused.name_taken'), 'name');
    }

    /**
     * A name everyone who sees it could read the value from.
     */
    public static function valueInName(): self
    {
        return new self('secret.value_in_name', __('secrets.refused.value_in_name'), 'name');
    }
}
