<?php

declare(strict_types=1);

namespace App\Api\Exceptions;

/**
 * The record's state does not allow this call: the journal answered state_blocked.
 */
final class StateBlocked extends ApiRefused
{
    public const string CODE = 'state_blocked';
}
