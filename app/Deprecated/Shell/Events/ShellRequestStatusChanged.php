<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Shell\Contracts\ShellRequestEvent;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Events\ShellEvent;

/**
 * A shell request moved on to its next status.
 *
 * @deprecated
 */
final readonly class ShellRequestStatusChanged implements ShellEvent, ShellRequestEvent
{
    public function __construct(public string $requestId, public RequestStatus $status) {}
}
