<?php

declare(strict_types=1);

namespace App\Http\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * An action of a page on a record the user reads but may not change. The page stays, and shows the refusal.
 */
final class ActionRefused extends DomainRefusal
{
    /**
     * The refusal for who reads the record.
     */
    public static function forReader(): self
    {
        return new self('action.read_only', __('core.policy.read_only'));
    }
}
