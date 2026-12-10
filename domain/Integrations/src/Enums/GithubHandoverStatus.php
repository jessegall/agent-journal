<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

/**
 * Where a handover of the GitHub CLI's login stands: waiting for its script, or the login was handed over.
 *
 * @deprecated
 */
enum GithubHandoverStatus: string
{
    case Waiting = 'waiting';
    case HandedOver = 'handed-over';
}
