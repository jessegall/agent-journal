<?php

declare(strict_types=1);

namespace App\Connections\Exceptions;

use RuntimeException;

/**
 * A connection's module no longer sends its credentials where, how or with what code they were approved, so nothing
 * of its credentials is read until the owner approves the policy again.
 */
final class IntegrationPolicyChanged extends RuntimeException
{
    public static function since(string $module): self
    {
        return new self("The {$module} integration changed its recipients, code or permissions since you approved them; connect it again to approve the change.");
    }

    public static function neverApproved(string $module): self
    {
        return new self("The {$module} integration's recipients were never approved.");
    }
}
