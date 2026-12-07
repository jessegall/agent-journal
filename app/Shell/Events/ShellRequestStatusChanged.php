<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Shell\Contracts\ShellRequestEvent;
use App\Shell\Enums\RequestStatus;

/**
 * A shell request moved on to its next status.
 */
final readonly class ShellRequestStatusChanged implements ShellEvent, ShellRequestEvent
{
    use DefersUntilCommit;

    public function __construct(public string $requestId, public RequestStatus $status) {}
}
