<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Enums;

/**
 * Where the grant an exchange returned stands before it becomes an account, or is cleaned up.
 */
enum CandidateStatus: string
{
    case Reserved = 'reserved';
    case Staged = 'staged';
    case Attached = 'attached';
    case Cleanup = 'cleanup';
    case Retired = 'retired';
}
